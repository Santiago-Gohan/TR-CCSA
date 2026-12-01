<?php
require_once __DIR__ . '/../config/conexion.php';

class ModeloLogin {
    public static function buscarPorDocumento($documento) {
        $pdo = Conexion::conectar();

        $sql = "SELECT id_usuario, documento, nombres, apellidos, correo, 
                       ficha_formacion, password_hash, rol, estado 
                FROM usuarios 
                WHERE documento = :documento 
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':documento', $documento, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetch();
    }
}