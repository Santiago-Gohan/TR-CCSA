<?php
session_start();
require_once __DIR__ . '/../models/mdrecuperar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // Paso 1: Solicitar código de verificación
    if ($accion === 'solicitar_codigo') {
        $identificador = trim($_POST['identificador'] ?? '');

        if (empty($identificador)) {
            header("Location: ../views/recuperar.php?err=" . urlencode("Ingresa tu número de documento o correo."));
            exit;
        }

        $res = ModeloRecuperar::generarCodigo($identificador);

        if ($res['ok']) {
            $_SESSION['recup_id_usuario'] = $res['id_usuario'];
            $_SESSION['recup_correo']     = $res['correo'];
            // En entorno local (XAMPP sin servidor SMTP) mostramos el código en pantalla para pruebas
            $_SESSION['recup_demo_cod']   = $res['codigo'];

            header("Location: ../views/recuperar.php?paso=2");
        } else {
            header("Location: ../views/recuperar.php?err=" . urlencode($res['mensaje']));
        }
        exit;
    }

    // Paso 2: Validar código y cambiar clave
    if ($accion === 'cambiar_clave') {
        $idUsuario = (int)($_SESSION['recup_id_usuario'] ?? 0);
        $codigo    = trim($_POST['codigo'] ?? '');
        $pass1     = $_POST['password'] ?? '';
        $pass2     = $_POST['confirmar_password'] ?? '';

        if (!$idUsuario) {
            header("Location: ../views/recuperar.php");
            exit;
        }

        if (strlen($pass1) < 6) {
            header("Location: ../views/recuperar.php?paso=2&err=" . urlencode("La nueva contraseña debe tener mínimo 6 caracteres."));
            exit;
        }

        if ($pass1 !== $pass2) {
            header("Location: ../views/recuperar.php?paso=2&err=" . urlencode("Las contraseñas no coinciden."));
            exit;
        }

        $res = ModeloRecuperar::restablecerPassword($idUsuario, $codigo, $pass1);

        if ($res['ok']) {
            unset($_SESSION['recup_id_usuario'], $_SESSION['recup_correo'], $_SESSION['recup_demo_cod']);
            header("Location: ../views/recuperar.php?paso=3");
        } else {
            header("Location: ../views/recuperar.php?paso=2&err=" . urlencode($res['mensaje']));
        }
        exit;
    }
}

header("Location: ../views/recuperar.php");
exit;