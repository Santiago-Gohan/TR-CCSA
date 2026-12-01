<?php
session_start();
$paso = (int)($_GET['paso'] ?? 1);
if ($paso === 2 && empty($_SESSION['recup_id_usuario'])) {
    $paso = 1;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - Fichas Almuerzo SENA</title>
    <link rel="stylesheet" href="../styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-body">

    <main class="login-container">
        <!-- Panel Izquierdo -->
        <section class="login-banner">
            <div class="banner-header">
                <span class="badge-sena">SENA</span>
                <span class="badge-subtitle">Bienestar al Aprendiz</span>
            </div>

            <div class="banner-content">
                <h1>Almuerzos<br>Subsidiados<br><span class="price-highlight">$2.000 COP</span></h1>
                <p>Recupera el acceso a tu cuenta en dos pasos mediante un código de verificación temporal.</p>
            </div>

            <div class="banner-footer">
                <div class="info-pill">
                    <span>Soporte de acceso institucional</span>
                </div>
            </div>
        </section>

        <!-- Panel Derecho -->
        <section class="login-form-section">
            <div class="form-wrapper">

                <?php if (isset($_GET['err'])): ?>
                    <div class="alert-error">
                        <?= htmlspecialchars($_GET['err']) ?>
                    </div>
                <?php endif; ?>

                <?php if ($paso === 1): ?>
                    <h2>Restablecer Clave</h2>
                    <p class="form-subtitle">Ingresa tu documento o correo registrado para generar el código</p>

                    <form action="../controllers/ctrrecuperar.php" method="POST" class="auth-form">
                        <input type="hidden" name="accion" value="solicitar_codigo">

                        <div class="input-group">
                            <label for="identificador">Documento o Correo Electrónico</label>
                            <input type="text" id="identificador" name="identificador" placeholder="Ej: 1098765432" required>
                        </div>

                        <button type="submit" class="btn-primary">Enviar Código</button>
                    </form>

                <?php elseif ($paso === 2): ?>
                    <h2>Verificar Código</h2>
                    <p class="form-subtitle">Ingresa el código de 6 dígitos enviado a <strong><?= htmlspecialchars($_SESSION['recup_correo']) ?></strong></p>

                    <!-- Aviso de prueba local para XAMPP -->
                    <?php if (!empty($_SESSION['recup_demo_cod'])): ?>
                        <div class="demo-code-banner">
                            Código de verificación (Modo Local): <strong><?= htmlspecialchars($_SESSION['recup_demo_cod']) ?></strong>
                        </div>
                    <?php endif; ?>

                    <form action="../controllers/ctrrecuperar.php" method="POST" class="auth-form">
                        <input type="hidden" name="accion" value="cambiar_clave">

                        <div class="input-group">
                            <label for="codigo">Código de Verificación (6 dígitos)</label>
                            <input type="text" id="codigo" name="codigo" maxlength="6" class="code-input" placeholder="000000" required>
                        </div>

                        <div class="input-group">
                            <label for="password">Nueva Contraseña</label>
                            <input type="password" id="password" name="password" placeholder="Mínimo 6 caracteres" required>
                        </div>

                        <div class="input-group">
                            <label for="confirmar_password">Confirmar Nueva Contraseña</label>
                            <input type="password" id="confirmar_password" name="confirmar_password" placeholder="Repite tu contraseña" required>
                        </div>

                        <button type="submit" class="btn-primary">Actualizar Contraseña</button>
                    </form>

                <?php else: ?>
                    <h2>¡Clave Actualizada!</h2>
                    <p class="form-subtitle">Tu contraseña ha sido restablecida exitosamente.</p>

                    <div class="alert-success-box">
                        Ya puedes ingresar al sistema con tu número de documento y tu nueva clave.
                    </div>

                    <a href="login.php" class="btn-primary" style="display:block; text-align:center; text-decoration:none;">
                        Ir a Iniciar Sesión
                    </a>
                <?php endif; ?>

                <div class="form-footer">
                    <p><a href="login.php" class="link-register">&larr; Volver al inicio de sesión</a></p>
                </div>
            </div>
        </section>
    </main>

</body>
</html>