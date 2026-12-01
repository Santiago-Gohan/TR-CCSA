<?php
require_once __DIR__ . '/../models/mdregistro.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_registro'])) {
    $nombres         = trim($_POST['nombres'] ?? '');
    $apellidos       = trim($_POST['apellidos'] ?? '');
    $documento       = trim($_POST['documento'] ?? '');
    $fichaFormacion  = trim($_POST['ficha_formacion'] ?? '');
    $correo          = trim($_POST['correo'] ?? '');
    $telefono        = trim($_POST['telefono'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmar       = $_POST['confirmar_password'] ?? '';

    // Validaciones básicas
    if (empty($nombres) || empty($apellidos) || empty($documento) || empty($fichaFormacion) || empty($correo) || empty($password)) {
        header("Location: ../views/registro.php?err=" . urlencode("Por favor completa todos los campos obligatorios."));
        exit;
    }

    if (strlen($password) < 6) {
        header("Location: ../views/registro.php?err=" . urlencode("La contraseña debe tener al menos 6 caracteres."));
        exit;
    }

    if ($password !== $confirmar) {
        header("Location: ../views/registro.php?err=" . urlencode("Las contraseñas no coinciden."));
        exit;
    }

    if (ModeloRegistro::existeUsuario($documento, $correo)) {
        header("Location: ../views/registro.php?err=" . urlencode("Ya existe una cuenta registrada con ese documento o correo."));
        exit;
    }

    $guardado = ModeloRegistro::registrarAprendiz([
        'nombres'         => $nombres,
        'apellidos'       => $apellidos,
        'documento'       => $documento,
        'ficha_formacion' => $fichaFormacion,
        'correo'          => $correo,
        'telefono'        => $telefono,
        'password'        => $password
    ]);

    if ($guardado) {
        header("Location: ../views/registro.php?ok=1");
    } else {
        header("Location: ../views/registro.php?err=" . urlencode("Ocurrió un error al crear la cuenta. Intenta nuevamente."));
    }
    exit;
}

header("Location: ../views/registro.php");
exit;