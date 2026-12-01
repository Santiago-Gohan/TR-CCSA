<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'aprendiz') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../models/mdcliente.php';

$jornada = ModeloCliente::obtenerJornadaHoy();
$fichaHoy = $jornada ? ModeloCliente::obtenerFichaUsuarioHoy($_SESSION['id_usuario'], $jornada['id_jornada']) : null;
$primerNombre = explode(' ', trim($_SESSION['nombres']))[0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Aprendiz - Fichas Almuerzo SENA</title>
    <link rel="stylesheet" href="../styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="dashboard-body">

    <!-- Barra Superior -->
    <header class="topbar">
        <div class="topbar-brand">
            <span class="badge-sena">SENA</span>
            <span class="brand-title">Fichas Almuerzo</span>
        </div>
        <div class="topbar-user">
            <span class="user-ficha">Ficha: <?= htmlspecialchars($_SESSION['ficha_formacion'] ?? 'N/A') ?></span>
            <a href="../controllers/logout.php" class="btn-logout">Cerrar sesión</a>
        </div>
    </header>

    <main class="dashboard-container">

        <!-- Alertas de confirmación o error -->
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert-banner <?= ($_GET['tipo'] ?? '') === 'ok' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <?php if (!$jornada): ?>
            <section class="card empty-state">
                <h2>No hay jornada programada para hoy</h2>
                <p>Vuelve más tarde o consulta los horarios de Bienestar al Aprendiz.</p>
            </section>
        <?php else: ?>
            <div class="dashboard-grid">

                <!-- COLUMNA IZQUIERDA: Saludo, Cupos y Menú -->
                <div class="grid-col-main">

                    <!-- Tarjeta de Cupos (Estilo Figma: Hola, Cristian + 18 / 100) -->
                    <section class="card card-cupos">
                        <div class="card-header-row">
                            <div>
                                <h1 class="greeting-title">Hola, <?= htmlspecialchars($primerNombre) ?></h1>
                                <p class="text-muted">Horario: <?= substr($jornada['hora_apertura'], 0, 5) ?> AM - <?= substr($jornada['hora_cierre'], 0, 5) ?> AM</p>
                            </div>
                            <span class="status-pill status-<?= $jornada['estado'] ?>">
                                <?= ucfirst($jornada['estado']) ?>
                            </span>
                        </div>

                        <div class="counter-box">
                            <div class="counter-numbers">
                                <span class="num-current"><?= (int)$jornada['cupos_ocupados'] ?></span>
                                <span class="num-separator">/</span>
                                <span class="num-total"><?= (int)$jornada['cupos_totales'] ?></span>
                            </div>
                            <p class="counter-label">Fichas asignadas hoy &bull; Valor: <strong>$<?= number_format($jornada['valor_almuerzo'], 0, ',', '.') ?> COP</strong></p>
                        </div>

                        <?php if (!$fichaHoy && $jornada['estado'] === 'abierta'): ?>
                            <form action="../controllers/ctrcliente.php" method="POST" class="reserve-form">
                                <input type="hidden" name="accion" value="reservar">
                                <input type="hidden" name="id_jornada" value="<?= $jornada['id_jornada'] ?>">

                                <label class="method-label">Selecciona método de pago:</label>
                                <div class="payment-options">
                                    <label class="radio-card">
                                        <input type="radio" name="metodo_pago" value="efectivo_caja" checked>
                                        <span>Efectivo en Caja</span>
                                    </label>
                                    <label class="radio-card">
                                        <input type="radio" name="metodo_pago" value="en_linea">
                                        <span>Pago en Línea</span>
                                    </label>
                                </div>

                                <button type="submit" class="btn-primary">Solicitar Mi Ficha</button>
                            </form>
                        <?php elseif (!$fichaHoy): ?>
                            <div class="closed-notice">
                                Las reservas para hoy se encuentran cerradas o agotadas.
                            </div>
                        <?php endif; ?>
                    </section>

                    <!-- Tarjeta Menú de Hoy -->
                    <section class="card card-menu">
                        <div class="menu-header">
                            <h2>Menú de Hoy</h2>
                            <span class="menu-date"><?= date('d/m/Y', strtotime($jornada['fecha'])) ?></span>
                        </div>
                        <p class="menu-description"><?= nl2br(htmlspecialchars($jornada['menu_descripcion'])) ?></p>
                    </section>

                </div>

                <!-- COLUMNA DERECHA: Tarjeta Verde de Ficha y QR -->
                <div class="grid-col-side">
                    <?php if ($fichaHoy): ?>
                        <?php 
                            $numFormateado = str_pad($fichaHoy['numero_ficha'], 3, '0', STR_PAD_LEFT);
                            $esExpirada = ($fichaHoy['estado_ficha'] === 'expirada');
                        ?>
                        <section class="ticket-card <?= $esExpirada ? 'ticket-expired' : '' ?>">
                            <div class="ticket-top">
                                <span class="ticket-label">TICKET DIGITAL SENA</span>
                                <h2 class="ticket-number">FICHA #<?= $numFormateado ?></h2>
                            </div>

                            <div class="qr-wrapper">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=<?= urlencode($fichaHoy['codigo_qr']) ?>" 
                                     alt="Código QR Ficha #<?= $numFormateado ?>">
                                <span class="qr-code-text"><?= htmlspecialchars($fichaHoy['codigo_qr']) ?></span>
                            </div>

                            <div class="ticket-details">
                                <div class="detail-row">
                                    <span>Estado:</span>
                                    <strong class="badge-estado-<?= $fichaHoy['estado_ficha'] ?>">
                                        <?= strtoupper(str_replace('_', ' ', $fichaHoy['estado_ficha'])) ?>
                                    </strong>
                                </div>
                                <div class="detail-row">
                                    <span>Método:</span>
                                    <span><?= $fichaHoy['metodo_pago'] === 'en_linea' ? 'Pago en Línea' : 'Efectivo en Caja' ?></span>
                                </div>
                                <div class="detail-row">
                                    <span>Total:</span>
                                    <strong>$<?= number_format($fichaHoy['monto'] ?? $jornada['valor_almuerzo'], 0, ',', '.') ?> COP</strong>
                                </div>
                            </div>

                            <?php if ($fichaHoy['estado_ficha'] === 'pendiente_pago'): ?>
                                <form action="../controllers/ctrcliente.php" method="POST" class="pay-now-form">
                                    <input type="hidden" name="accion" value="pagar_linea">
                                    <input type="hidden" name="id_ficha" value="<?= $fichaHoy['id_ficha'] ?>">
                                    <button type="submit" class="btn-pay-online">Completar Pago en Línea ($2.000)</button>
                                </form>
                                <p class="ticket-hint">O acércate a caja antes de las <?= date('h:i A', strtotime($fichaHoy['fecha_expiracion_pago'])) ?> para pagar en efectivo.</p>
                            <?php elseif ($fichaHoy['estado_ficha'] === 'pagada'): ?>
                                <p class="ticket-hint">Presenta este código QR en la ventanilla del comedor para reclamar tu bandeja.</p>
                            <?php endif; ?>
                        </section>
                    <?php else: ?>
                        <section class="card ticket-placeholder">
                            <h3>Aún no tienes ficha hoy</h3>
                            <p>Selecciona tu método de pago y presiona <strong>Solicitar Mi Ficha</strong> para generar tu código QR.</p>
                        </section>
                    <?php endif; ?>
                </div>

            </div>
        <?php endif; ?>
    </main>

</body>
</html>