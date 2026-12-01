<?php
session_start();
require_once __DIR__ . '/../models/mdcliente.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'aprendiz') {
    header("Location: ../views/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idUsuario = $_SESSION['id_usuario'];
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'reservar') {
        $idJornada  = (int)($_POST['id_jornada'] ?? 0);
        $metodoPago = $_POST['metodo_pago'] ?? 'efectivo_caja';

        $resultado = ModeloCliente::reservarFicha($idUsuario, $idJornada, $metodoPago);
        $tipo = $resultado['ok'] ? 'ok' : 'err';
        header("Location: ../views/cliente.php?msg=" . urlencode($resultado['mensaje']) . "&tipo=$tipo");
        exit;
    }

    if ($accion === 'pagar_linea') {
        $idFicha = (int)($_POST['id_ficha'] ?? 0);
        $exito = ModeloCliente::pagarEnLinea($idFicha, $idUsuario);
        $msg = $exito ? 'Pago en línea confirmado. Tu ficha está lista para reclamar.' : 'No se pudo procesar el pago.';
        $tipo = $exito ? 'ok' : 'err';
        header("Location: ../views/cliente.php?msg=" . urlencode($msg) . "&tipo=$tipo");
        exit;
    }
}

header("Location: ../views/cliente.php");
exit;