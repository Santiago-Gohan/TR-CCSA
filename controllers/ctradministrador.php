<?php
session_start();
require_once __DIR__ . '/../models/mdadministrador.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../views/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idAdmin = $_SESSION['id_usuario'];
    $accion  = $_POST['accion'] ?? '';

    if ($accion === 'guardar_jornada') {
        $cupos    = (int)($_POST['cupos_totales'] ?? 100);
        $apertura = $_POST['hora_apertura'] ?? '08:00';
        $cierre   = $_POST['hora_cierre'] ?? '11:30';
        $menu     = trim($_POST['menu_descripcion'] ?? '');
        $estado   = $_POST['estado'] ?? 'abierta';

        $res = ModeloAdministrador::guardarJornadaHoy($cupos, $apertura, $cierre, $menu, $estado, $idAdmin);
    } elseif ($accion === 'validar_rapido') {
        $criterio   = $_POST['criterio'] ?? '';
        $subaccion  = $_POST['subaccion'] ?? 'entregar';
        $res = ModeloAdministrador::validarPorBuscador($criterio, $subaccion, $idAdmin);
    } elseif ($accion === 'cobrar_ficha') {
        $idFicha = (int)($_POST['id_ficha'] ?? 0);
        $res = ModeloAdministrador::confirmarPagoCaja($idFicha, $idAdmin);
    } elseif ($accion === 'entregar_ficha') {
        $idFicha = (int)($_POST['id_ficha'] ?? 0);
        $res = ModeloAdministrador::confirmarEntrega($idFicha, $idAdmin);
    } else {
        $res = ['ok' => false, 'mensaje' => 'Acción no válida.'];
    }

    $tipo = $res['ok'] ? 'ok' : 'err';
    header("Location: ../views/administrador.php?msg=" . urlencode($res['mensaje']) . "&tipo=$tipo");
    exit;
}

header("Location: ../views/administrador.php");
exit;