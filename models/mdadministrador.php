<?php
require_once __DIR__ . '/../config/conexion.php';

class ModeloAdministrador {

    // Obtener la jornada de hoy (si existe)
    public static function obtenerJornadaHoy() {
        $pdo = Conexion::conectar();
        $stmt = $pdo->query("SELECT * FROM jornadas_almuerzo WHERE fecha = CURDATE() LIMIT 1");
        return $stmt->fetch();
    }

    // Crear o actualizar la configuración de cupos, horarios y menú de hoy
    public static function guardarJornadaHoy($cuposTotales, $horaApertura, $horaCierre, $menuDescripcion, $estado, $idAdmin) {
        $pdo = Conexion::conectar();
        $jornadaActual = self::obtenerJornadaHoy();

        if ($jornadaActual) {
            // Evitar que los cupos totales queden por debajo de los ya reservados
            if ($cuposTotales < $jornadaActual['cupos_ocupados']) {
                return ['ok' => false, 'mensaje' => 'Los cupos totales no pueden ser menores a los ya ocupados (' . $jornadaActual['cupos_ocupados'] . ').'];
            }

            $sql = "UPDATE jornadas_almuerzo 
                    SET cupos_totales = :cupos, 
                        hora_apertura = :apertura, 
                        hora_cierre = :cierre, 
                        menu_descripcion = :menu, 
                        estado = :estado
                    WHERE id_jornada = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':cupos'    => $cuposTotales,
                ':apertura' => $horaApertura,
                ':cierre'   => $horaCierre,
                ':menu'     => $menuDescripcion,
                ':estado'   => $estado,
                ':id'       => $jornadaActual['id_jornada']
            ]);
            return ['ok' => true, 'mensaje' => 'Jornada de hoy actualizada correctamente.'];
        } else {
            $sql = "INSERT INTO jornadas_almuerzo 
                    (fecha, cupos_totales, cupos_ocupados, valor_almuerzo, hora_apertura, hora_cierre, menu_descripcion, estado, creado_por)
                    VALUES (CURDATE(), :cupos, 0, 2000.00, :apertura, :cierre, :menu, :estado, :admin)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':cupos'    => $cuposTotales,
                ':apertura' => $horaApertura,
                ':cierre'   => $horaCierre,
                ':menu'     => $menuDescripcion,
                ':estado'   => $estado,
                ':admin'    => $idAdmin
            ]);
            return ['ok' => true, 'mensaje' => 'Jornada de hoy creada y abierta con éxito.'];
        }
    }

    // Listar todas las fichas reservadas en la jornada de hoy
    public static function listarFichasHoy($idJornada) {
        $pdo = Conexion::conectar();
        $sql = "SELECT f.*, u.documento, u.nombres, u.apellidos, u.ficha_formacion,
                       p.metodo_pago, p.estado_pago, p.monto
                FROM fichas_reserva f
                INNER JOIN usuarios u ON f.id_usuario = u.id_usuario
                LEFT JOIN pagos p ON f.id_ficha = p.id_ficha
                WHERE f.id_jornada = :id_jornada
                ORDER BY f.numero_ficha ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_jornada' => $idJornada]);
        return $stmt->fetchAll();
    }

    // Confirmar pago en efectivo en caja
    public static function confirmarPagoCaja($idFicha, $idAdmin) {
        $pdo = Conexion::conectar();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT estado_ficha FROM fichas_reserva WHERE id_ficha = :id FOR UPDATE");
            $stmt->execute([':id' => $idFicha]);
            $ficha = $stmt->fetch();

            if (!$ficha || $ficha['estado_ficha'] !== 'pendiente_pago') {
                $pdo->rollBack();
                return ['ok' => false, 'mensaje' => 'Esta ficha no está pendiente de pago.'];
            }

            $pdo->prepare("UPDATE fichas_reserva SET estado_ficha = 'pagada' WHERE id_ficha = :id")
                ->execute([':id' => $idFicha]);

            $pdo->prepare("UPDATE pagos SET metodo_pago = 'efectivo_caja', estado_pago = 'completado', fecha_pago = NOW(), recibido_por = :admin WHERE id_ficha = :id")
                ->execute([':admin' => $idAdmin, ':id' => $idFicha]);

            $pdo->commit();
            return ['ok' => true, 'mensaje' => 'Pago en caja registrado. Ficha lista para entrega.'];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return ['ok' => false, 'mensaje' => 'Error al registrar el pago en caja.'];
        }
    }

    // Marcar el almuerzo como entregado
    public static function confirmarEntrega($idFicha, $idAdmin) {
        $pdo = Conexion::conectar();
        $stmt = $pdo->prepare("SELECT numero_ficha, estado_ficha FROM fichas_reserva WHERE id_ficha = :id");
        $stmt->execute([':id' => $idFicha]);
        $ficha = $stmt->fetch();

        if (!$ficha) {
            return ['ok' => false, 'mensaje' => 'Ficha no encontrada.'];
        }
        if ($ficha['estado_ficha'] === 'entregada') {
            return ['ok' => false, 'mensaje' => 'La FICHA #' . str_pad($ficha['numero_ficha'], 3, '0', STR_PAD_LEFT) . ' ya fue entregada anteriormente.'];
        }
        if ($ficha['estado_ficha'] !== 'pagada') {
            return ['ok' => false, 'mensaje' => 'La ficha aún no figura como pagada. Registra primero el pago en caja.'];
        }

        $upd = $pdo->prepare("UPDATE fichas_reserva SET estado_ficha = 'entregada', fecha_entrega = NOW(), entregado_por = :admin WHERE id_ficha = :id");
        $upd->execute([':admin' => $idAdmin, ':id' => $idFicha]);

        return ['ok' => true, 'mensaje' => '¡Almuerzo entregado! FICHA #' . str_pad($ficha['numero_ficha'], 3, '0', STR_PAD_LEFT) . ' validada.'];
    }

    // Búsqueda rápida por Código QR, Número de Ficha o Documento del aprendiz
    public static function validarPorBuscador($criterio, $tipoAccion, $idAdmin) {
        $pdo = Conexion::conectar();
        $criterio = trim($criterio);

        $sql = "SELECT f.id_ficha 
                FROM fichas_reserva f
                INNER JOIN jornadas_almuerzo j ON f.id_jornada = j.id_jornada
                INNER JOIN usuarios u ON f.id_usuario = u.id_usuario
                WHERE j.fecha = CURDATE()
                  AND (f.codigo_qr = :qr OR f.numero_ficha = :num OR u.documento = :doc)
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':qr'  => $criterio,
            ':num' => is_numeric($criterio) ? (int)$criterio : -1,
            ':doc' => $criterio
        ]);
        $ficha = $stmt->fetch();

        if (!$ficha) {
            return ['ok' => false, 'mensaje' => 'No se encontró ninguna ficha de hoy con ese código, número o documento.'];
        }

        if ($tipoAccion === 'cobrar') {
            return self::confirmarPagoCaja($ficha['id_ficha'], $idAdmin);
        }
        return self::confirmarEntrega($ficha['id_ficha'], $idAdmin);
    }
}