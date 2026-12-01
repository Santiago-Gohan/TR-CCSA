<?php
require_once __DIR__ . '/../config/conexion.php';

class ModeloRecuperar {

    // Buscar usuario por documento o correo y generar código de 6 dígitos
    public static function generarCodigo($identificador) {
        $pdo = Conexion::conectar();

        $sql = "SELECT id_usuario, nombres, correo 
                FROM usuarios 
                WHERE (documento = :doc OR correo = :correo) AND estado = 'activo' 
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':doc'    => $identificador,
            ':correo' => $identificador
        ]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            return ['ok' => false, 'mensaje' => 'No se encontró ninguna cuenta activa con ese documento o correo.'];
        }

        // Código aleatorio de 6 dígitos válido por 15 minutos
        $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $upd = $pdo->prepare("UPDATE usuarios 
                              SET codigo_recuperacion = :cod, 
                                  expiracion_codigo = DATE_ADD(NOW(), INTERVAL 15 MINUTE) 
                              WHERE id_usuario = :id");
        $upd->execute([
            ':cod' => $codigo,
            ':id'  => $usuario['id_usuario']
        ]);

        return [
            'ok'         => true,
            'id_usuario' => $usuario['id_usuario'],
            'correo'     => $usuario['correo'],
            'codigo'     => $codigo
        ];
    }

    // Validar el código y guardar la nueva contraseña
    public static function restablecerPassword($idUsuario, $codigo, $nuevaPassword) {
        $pdo = Conexion::conectar();

        $sql = "SELECT id_usuario 
                FROM usuarios 
                WHERE id_usuario = :id 
                  AND codigo_recuperacion = :cod 
                  AND expiracion_codigo >= NOW() 
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id'  => $idUsuario,
            ':cod' => $codigo
        ]);

        if (!$stmt->fetch()) {
            return ['ok' => false, 'mensaje' => 'El código es incorrecto o ya expiró.'];
        }

        $hash = password_hash($nuevaPassword, PASSWORD_DEFAULT);

        $upd = $pdo->prepare("UPDATE usuarios 
                              SET password_hash = :hash, 
                                  codigo_recuperacion = NULL, 
                                  expiracion_codigo = NULL 
                              WHERE id_usuario = :id");
        $upd->execute([
            ':hash' => $hash,
            ':id'   => $idUsuario
        ]);

        return ['ok' => true, 'mensaje' => 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.'];
    }
}