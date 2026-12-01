<?php
require_once __DIR__ . '/../config/conexion.php';

class ModeloCliente {


    // Libera automáticamente las fichas cuyo tiempo de pago (30 min) ya venció
    public static function liberarFichasExpiradas() {
        $pdo = Conexion::conectar();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->query("SELECT id_ficha, id_jornada 
                                 FROM fichas_reserva 
                                 WHERE estado_ficha = 'pendiente_pago' 
                                   AND fecha_expiracion_pago < NOW() 
                                 FOR UPDATE");
            $expiradas = $stmt->fetchAll();

            if (!empty($expiradas)) {
                $conteoPorJornada = [];
                $stmtUpdFicha = $pdo->prepare("UPDATE fichas_reserva SET estado_ficha = 'expirada' WHERE id_ficha = :id");
                $stmtUpdPago  = $pdo->prepare("UPDATE pagos SET estado_pago = 'rechazado' WHERE id_ficha = :id");

                foreach ($expiradas as $row) {
                    $stmtUpdFicha->execute([':id' => $row['id_ficha']]);
                    $stmtUpdPago->execute([':id' => $row['id_ficha']]);

                    $idJ = $row['id_jornada'];
                    $conteoPorJornada[$idJ] = ($conteoPorJornada[$idJ] ?? 0) + 1;
                }

                // Devolver los cupos liberados a la jornada del día
                $stmtUpdJornada = $pdo->prepare("UPDATE jornadas_almuerzo 
                                                 SET cupos_ocupados = GREATEST(0, cupos_ocupados - :cant),
                                                     estado = IF(estado = 'agotada', 'abierta', estado)
                                                 WHERE id_jornada = :id");
                foreach ($conteoPorJornada as $idJornada => $cantidad) {
                    $stmtUpdJornada->execute([
                        ':cant' => $cantidad,
                        ':id'   => $idJornada
                    ]);
                }
            }

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    // Obtener la jornada activa del día actual (ejecutando antes la limpieza de expiradas)
    public static function obtenerJornadaHoy() {
        self::liberarFichasExpiradas();
        $pdo = Conexion::conectar();
        $sql = "SELECT * FROM jornadas_almuerzo WHERE fecha = CURDATE() LIMIT 1";
        $stmt = $pdo->query($sql);
        return $stmt->fetch();
    }

    // Buscar si el aprendiz ya tiene una ficha en la jornada de hoy
    public static function obtenerFichaUsuarioHoy($idUsuario, $idJornada) {
        $pdo = Conexion::conectar();
        $sql = "SELECT f.*, p.metodo_pago, p.estado_pago, p.monto 
                FROM fichas_reserva f
                LEFT JOIN pagos p ON f.id_ficha = p.id_ficha
                WHERE f.id_usuario = :id_usuario AND f.id_jornada = :id_jornada
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_jornada' => $idJornada
        ]);
        return $stmt->fetch();
    }

    // Reservar una nueva ficha y descontar cupo de forma segura
    public static function reservarFicha($idUsuario, $idJornada, $metodoPago = 'efectivo_caja') {
        $pdo = Conexion::conectar();

        try {
            $pdo->beginTransaction();

            // Bloquear fila de la jornada para evitar sobrecupo simultáneo
            $stmtJornada = $pdo->prepare("SELECT * FROM jornadas_almuerzo WHERE id_jornada = :id FOR UPDATE");
            $stmtJornada->execute([':id' => $idJornada]);
            $jornada = $stmtJornada->fetch();

            if (!$jornada || $jornada['estado'] !== 'abierta' || $jornada['cupos_ocupados'] >= $jornada['cupos_totales']) {
                $pdo->rollBack();
                return ['ok' => false, 'mensaje' => 'No hay cupos disponibles en este momento.'];
            }

            // Calcular el siguiente número de ficha del día (#001, #035, etc.)
            $stmtNum = $pdo->prepare("SELECT COALESCE(MAX(numero_ficha), 0) + 1 AS siguiente FROM fichas_reserva WHERE id_jornada = :id");
            $stmtNum->execute([':id' => $idJornada]);
            $numeroFicha = (int)$stmtNum->fetch()['siguiente'];

          $codigoQr = 'SENA-ALM-' . date('Y') . '-J' . $idJornada . '-' . str_pad($numeroFicha, 3, '0', STR_PAD_LEFT) . '-U' . $idUsuario;
            $estadoFicha = ($metodoPago === 'en_linea') ? 'pagada' : 'pendiente_pago';

            // Insertar la ficha
            $sqlFicha = "INSERT INTO fichas_reserva 
                         (numero_ficha, codigo_qr, id_usuario, id_jornada, estado_ficha, fecha_expiracion_pago) 
                         VALUES (:num, :qr, :user, :jornada, :estado, DATE_ADD(NOW(), INTERVAL 30 MINUTE))";
            $stmtFicha = $pdo->prepare($sqlFicha);
            $stmtFicha->execute([
                ':num'     => $numeroFicha,
                ':qr'      => $codigoQr,
                ':user'    => $idUsuario,
                ':jornada' => $idJornada,
                ':estado'  => $estadoFicha
            ]);

            $idFicha = $pdo->lastInsertId();

            // Registrar el pago asociado
            $estadoPago = ($metodoPago === 'en_linea') ? 'completado' : 'pendiente';
            $referencia = ($metodoPago === 'en_linea') ? 'PSE-' . strtoupper(substr(uniqid(), -6)) : null;

            $sqlPago = "INSERT INTO pagos (id_ficha, metodo_pago, monto, referencia_transaccion, estado_pago) 
                        VALUES (:id_ficha, :metodo, :monto, :ref, :estado_pago)";
            $stmtPago = $pdo->prepare($sqlPago);
            $stmtPago->execute([
                ':id_ficha'    => $idFicha,
                ':metodo'      => $metodoPago,
                ':monto'       => $jornada['valor_almuerzo'],
                ':ref'         => $referencia,
                ':estado_pago' => $estadoPago
            ]);

            // Actualizar contador de cupos ocupados
            $nuevosOcupados = $jornada['cupos_ocupados'] + 1;
            $nuevoEstadoJornada = ($nuevosOcupados >= $jornada['cupos_totales']) ? 'agotada' : 'abierta';

            $stmtUpdate = $pdo->prepare("UPDATE jornadas_almuerzo SET cupos_ocupados = :ocupados, estado = :estado WHERE id_jornada = :id");
            $stmtUpdate->execute([
                ':ocupados' => $nuevosOcupados,
                ':estado'   => $nuevoEstadoJornada,
                ':id'       => $idJornada
            ]);

            $pdo->commit();
            return ['ok' => true, 'mensaje' => '¡Ficha reservada con éxito!'];

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'mensaje' => 'Error al generar la ficha. Es posible que ya tengas una asignada hoy.'];
        }
    }

    // Confirmar pago en línea de una ficha que estaba pendiente
    public static function pagarEnLinea($idFicha, $idUsuario) {
        $pdo = Conexion::conectar();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id_ficha FROM fichas_reserva WHERE id_ficha = :id AND id_usuario = :user AND estado_ficha = 'pendiente_pago'");
            $stmt->execute([':id' => $idFicha, ':user' => $idUsuario]);

            if (!$stmt->fetch()) {
                $pdo->rollBack();
                return false;
            }

            $ref = 'PSE-' . strtoupper(substr(uniqid(), -6));

            $pdo->prepare("UPDATE fichas_reserva SET estado_ficha = 'pagada' WHERE id_ficha = :id")
                ->execute([':id' => $idFicha]);

            $pdo->prepare("UPDATE pagos SET metodo_pago = 'en_linea', estado_pago = 'completado', referencia_transaccion = :ref, fecha_pago = NOW() WHERE id_ficha = :id")
                ->execute([':ref' => $ref, ':id' => $idFicha]);

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }
}