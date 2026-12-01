<?php
require_once __DIR__ . '/../config/conexion.php';

class ModeloRegistro {

    // Verificar si ya existe un usuario con el mismo documento o correo
    public static function existeUsuario($documento, $correo) {
        $pdo = Conexion::conectar();
        $sql = "SELECT id_usuario FROM usuarios WHERE documento = :doc OR correo = :correo LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':doc'    => $documento,
            ':correo' => $correo
        ]);
        return (bool)$stmt->fetch();
    }

    // Registrar un nuevo aprendiz en la base de datos
    public static function registrarAprendiz($datos) {
        $pdo = Conexion::conectar();

        $sql = "INSERT INTO usuarios 
                (documento, nombres, apellidos, correo, telefono, ficha_formacion, password_hash, rol) 
                VALUES 
                (:documento, :nombres, :apellidos, :correo, :telefono, :ficha_formacion, :password_hash, 'aprendiz')";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':documento'       => $datos['documento'],
            ':nombres'         => $datos['nombres'],
            ':apellidos'       => $datos['apellidos'],
            ':correo'          => $datos['correo'],
            ':telefono'        => $datos['telefono'],
            ':ficha_formacion' => $datos['ficha_formacion'],
            ':password_hash'   => password_hash($datos['password'], PASSWORD_DEFAULT)
        ]);
    }
}