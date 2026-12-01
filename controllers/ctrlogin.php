<?php
session_start();
require_once __DIR__ . '/../models/mdlogin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_login'])) {
    $documento = trim($_POST['documento'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (empty($documento) || empty($password)) {
        header("Location: ../views/login.php?error=1");
        exit;
    }

    $usuario = ModeloLogin::buscarPorDocumento($documento);

    // Verifica que exista, esté activo y que la contraseña coincida con el hash
    if ($usuario && $usuario['estado'] === 'activo' && password_verify($password, $usuario['password_hash'])) {
        
        // Guardar datos en la sesión
        $_SESSION['id_usuario']      = $usuario['id_usuario'];
        $_SESSION['documento']       = $usuario['documento'];
        $_SESSION['nombres']         = $usuario['nombres'];
        $_SESSION['apellidos']       = $usuario['apellidos'];
        $_SESSION['ficha_formacion'] = $usuario['ficha_formacion'];
        $_SESSION['rol']             = $usuario['rol'];

        // Redirigir según el rol a las vistas que ya tienes creadas
        if ($usuario['rol'] === 'admin') {
            header("Location: ../views/administrador.php");
        } else {
            header("Location: ../views/cliente.php");
        }
        exit;
    } else {
        header("Location: ../views/login.php?error=1");
        exit;
    }
} else {
    header("Location: ../views/login.php");
    exit;
}