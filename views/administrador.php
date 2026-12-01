<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../models/mdadministrador.php';

$jornada = ModeloAdministrador::obtenerJornadaHoy();
$fichas  = $jornada ? ModeloAdministrador::listarFichasHoy($jornada['id_jornada']) : [];

// Calcular métricas rápidas para las tarjetas superiores
$totalPagadas    = 0;
$totalEntregadas = 0;
$recaudoHoy      = 0;

foreach ($fichas as $f) {
    if (in_array($f['estado_ficha'], ['pagada', 'entregada'])) {
        $totalPagadas++;
        $recaudoHoy += (float)($f['monto'] ?? 2000);
    }
    if ($f['estado_ficha'] === 'entregada') {
        $totalEntregadas++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador - Fichas Almuerzo SENA</title>
    <link rel="stylesheet" href="../styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="dashboard-body">

    <!-- Barra Superior -->
    <header class="topbar">
        <div class="topbar-brand">
            <span class="badge-sena">SENA</span>
            <span class="brand-title">Administración Comedor</span>
        </div>
        <div class="topbar-user">
            <span class="user-ficha">Admin: <?= htmlspecialchars($_SESSION['nombres']) ?></span>
            <a href="../controllers/logout.php" class="btn-logout">Cerrar sesión</a>
        </div>
    </header>

    <main class="admin-container">

        <!-- Alertas -->
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert-banner <?= ($_GET['tipo'] ?? '') === 'ok' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <!-- Tarjetas de Resumen (KPIs) -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <span class="kpi-label">Cupos Reservados</span>
                <strong class="kpi-value">
                    <?= $jornada ? (int)$jornada['cupos_ocupados'] . ' / ' . (int)$jornada['cupos_totales'] : '0 / 0' ?>
                </strong>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Fichas Pagadas</span>
                <strong class="kpi-value text-green"><?= $totalPagadas ?></strong>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Almuerzos Entregados</span>
                <strong class="kpi-value"><?= $totalEntregadas ?></strong>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Recaudo Confirmado</span>
                <strong class="kpi-value text-green">$<?= number_format($recaudoHoy, 0, ',', '.') ?></strong>
            </div>
        </section>

        <!-- Fila Principal: Validador QR/Ficha + Configuración de Cupos y Menú -->
        <section class="admin-panels-grid">
<!-- Panel Izquierdo: Validar Entrega / Caja con Escáner QR -->
            <div class="card admin-validator-card">
                <div class="validator-header">
                    <span class="ticket-label">PUNTO DE CONTROL</span>
                    <h2>Validar Ficha o Código QR</h2>
                    <p>Escanea el QR con la cámara o escribe el número de ficha o documento.</p>
                </div>

                <!-- Botón para activar/desactivar cámara -->
                <div style="margin-bottom: 14px;">
                    <button type="button" id="btn-toggle-qr" class="btn-scan-qr">
                        📷 Escanear QR con Cámara
                    </button>
                </div>

                <!-- Contenedor donde se abre la cámara -->
                <div id="qr-reader-box" style="display: none; margin-bottom: 16px;">
                    <div id="qr-reader" style="width: 100%; border-radius: 12px; overflow: hidden; background: #000;"></div>
                    <p style="font-size: 0.78rem; color: #A7F3D0; text-align: center; margin-top: 6px;">
                        Apunta la cámara al código QR del aprendiz
                    </p>
                </div>

                <form action="../controllers/ctradministrador.php" method="POST" id="form-validador" class="validator-form">
                    <input type="hidden" name="accion" value="validar_rapido">

                    <div class="input-group">
                        <input type="text" 
                               id="input-criterio-qr"
                               name="criterio" 
                               placeholder="Ej: SENA-ALM-2026-036-U5 o 36" 
                               required 
                               autofocus>
                    </div>

                    <div class="validator-buttons">
                        <button type="submit" name="subaccion" value="cobrar" class="btn-caja">
                            1. Registrar Pago Caja
                        </button>
                        <button type="submit" name="subaccion" value="entregar" id="btn-submit-entregar" class="btn-primary">
                            2. Entregar Almuerzo
                        </button>
                    </div>
                </form>
            </div>
            </div>

            <!-- Panel Derecho: Ajustar Cupos, Horario y Menú -->
            <div class="card">
                <div class="card-header-row" style="margin-bottom: 16px;">
                    <div>
                        <h2 style="font-size: 1.2rem; color: var(--verde-oscuro);">Jornada y Menú de Hoy</h2>
                        <p class="text-muted">Configura disponibilidad y menú del <?= date('d/m/Y') ?></p>
                    </div>
                    <span class="status-pill status-<?= $jornada['estado'] ?? 'cerrada' ?>">
                        <?= ucfirst($jornada['estado'] ?? 'Sin abrir') ?>
                    </span>
                </div>

                <form action="../controllers/ctradministrador.php" method="POST">
                    <input type="hidden" name="accion" value="guardar_jornada">

                    <div class="form-row-3">
                        <div class="input-group">
                            <label>Cupos Totales</label>
                            <input type="number" name="cupos_totales" min="1" max="500" 
                                   value="<?= (int)($jornada['cupos_totales'] ?? 100) ?>" required>
                        </div>
                        <div class="input-group">
                            <label>Apertura</label>
                            <input type="time" name="hora_apertura" 
                                   value="<?= substr($jornada['hora_apertura'] ?? '08:00:00', 0, 5) ?>" required>
                        </div>
                        <div class="input-group">
                            <label>Cierre</label>
                            <input type="time" name="hora_cierre" 
                                   value="<?= substr($jornada['hora_cierre'] ?? '11:30:00', 0, 5) ?>" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Estado de Reservas</label>
                        <select name="estado" class="select-control">
                            <option value="abierta" <?= ($jornada['estado'] ?? '') === 'abierta' ? 'selected' : '' ?>>Abierta (Recibiendo reservas)</option>
                            <option value="cerrada" <?= ($jornada['estado'] ?? '') === 'cerrada' ? 'selected' : '' ?>>Cerrada</option>
                            <option value="agotada" <?= ($jornada['estado'] ?? '') === 'agotada' ? 'selected' : '' ?>>Agotada</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Descripción del Menú</label>
                        <textarea name="menu_descripcion" rows="2" class="textarea-control" required><?= htmlspecialchars($jornada['menu_descripcion'] ?? 'Sopa del día, arroz blanco, proteína, principio, ensalada y jugo natural.') ?></textarea>
                    </div>

                    <button type="submit" class="btn-primary">Guardar Configuración</button>
                </form>
            </div>

        </section>

        <!-- Tabla de Control de Almuerzos -->
        <section class="card" style="margin-top: 24px;">
            <div class="card-header-row" style="margin-bottom: 16px;">
                <div>
                    <h2 style="font-size: 1.2rem; color: var(--verde-oscuro);">Control de Almuerzos de Hoy</h2>
                    <p class="text-muted">Listado de fichas reservadas por los aprendices</p>
                </div>
            </div>

            <?php if (empty($fichas)): ?>
                <p class="text-muted" style="text-align: center; padding: 24px 0;">Aún no hay fichas reservadas en la jornada de hoy.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Ficha</th>
                                <th>Aprendiz</th>
                                <th>Documento</th>
                                <th>Programa</th>
                                <th>Pago</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fichas as $f): ?>
                                <?php $numF = '#' . str_pad($f['numero_ficha'], 3, '0', STR_PAD_LEFT); ?>
                                <tr>
                                    <td><strong><?= $numF ?></strong></td>
                                    <td><?= htmlspecialchars($f['nombres'] . ' ' . $f['apellidos']) ?></td>
                                    <td><?= htmlspecialchars($f['documento']) ?></td>
                                    <td><?= htmlspecialchars($f['ficha_formacion'] ?? '-') ?></td>
                                    <td><?= $f['metodo_pago'] === 'en_linea' ? 'En Línea' : 'Caja' ?></td>
                                    <td>
                                        <span class="badge-table estado-<?= $f['estado_ficha'] ?>">
                                            <?= strtoupper(str_replace('_', ' ', $f['estado_ficha'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($f['estado_ficha'] === 'pendiente_pago'): ?>
                                            <form action="../controllers/ctradministrador.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="accion" value="cobrar_ficha">
                                                <input type="hidden" name="id_ficha" value="<?= $f['id_ficha'] ?>">
                                                <button type="submit" class="btn-mini btn-mini-amber">Cobrar Caja</button>
                                            </form>
                                        <?php elseif ($f['estado_ficha'] === 'pagada'): ?>
                                            <form action="../controllers/ctradministrador.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="accion" value="entregar_ficha">
                                                <input type="hidden" name="id_ficha" value="<?= $f['id_ficha'] ?>">
                                                <button type="submit" class="btn-mini btn-mini-green">Entregar</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Completado</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    </main>
<!-- Librería de escaneo QR en tiempo real -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        const btnToggleQr = document.getElementById('btn-toggle-qr');
        const qrReaderBox = document.getElementById('qr-reader-box');
        const inputCriterio = document.getElementById('input-criterio-qr');
        const btnEntregar = document.getElementById('btn-submit-entregar');

        let html5QrCode = null;
        let camaraActiva = false;

        btnToggleQr.addEventListener('click', async () => {
            if (!camaraActiva) {
                qrReaderBox.style.display = 'block';
                btnToggleQr.textContent = '✖ Cerrar Cámara';
                btnToggleQr.style.backgroundColor = '#DC2626';

                html5QrCode = new Html5Qrcode("qr-reader");
                try {
                    await html5QrCode.start(
                        { facingMode: "environment" },
                        { fps: 10, qrbox: { width: 220, height: 220 } },
                        (decodedText) => {
                            inputCriterio.value = decodedText;
                            detenerCamara();
                            btnEntregar.click();
                        },
                        (errorMessage) => {}
                    );
                    camaraActiva = true;
                } catch (err) {
                    alert("No se pudo acceder a la cámara. Verifica los permisos del navegador.");
                    qrReaderBox.style.display = 'none';
                    btnToggleQr.textContent = '📷 Escanear QR con Cámara';
                    btnToggleQr.style.backgroundColor = '';
                }
            } else {
                detenerCamara();
            }
        });

        async function detenerCamara() {
            if (html5QrCode && camaraActiva) {
                await html5QrCode.stop();
                html5QrCode.clear();
            }
            camaraActiva = false;
            qrReaderBox.style.display = 'none';
            btnToggleQr.textContent = '📷 Escanear QR con Cámara';
            btnToggleQr.style.backgroundColor = '';
        }
    </script>
</body>
</html>