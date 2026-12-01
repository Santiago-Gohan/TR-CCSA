<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Aprendiz - Fichas Almuerzo SENA</title>
    <link rel="stylesheet" href="../styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-body">

    <main class="login-container register-container">
        <!-- Panel Izquierdo: Verde oscuro institucional -->
        <section class="login-banner">
            <div class="banner-header">
                <span class="badge-sena">SENA</span>
                <span class="badge-subtitle">Bienestar al Aprendiz</span>
            </div>

            <div class="banner-content">
                <h1>Almuerzos<br>Subsidiados<br><span class="price-highlight">$2.000 COP</span></h1>
                <p>Crea tu cuenta de aprendiz para reservar tu almuerzo diario y generar tu ficha digital con código QR.</p>
            </div>

            <div class="banner-footer">
                <div class="info-pill">
                    <span>Exclusivo para aprendices en formación activa</span>
                </div>
            </div>
        </section>

        <!-- Panel Derecho: Formulario de Registro -->
        <section class="login-form-section register-form-section">
            <div class="form-wrapper register-wrapper">
                <h2>Registro Aprendiz</h2>
                <p class="form-subtitle">Completa tus datos institucionales para crear tu cuenta</p>

                <?php if (isset($_GET['err'])): ?>
                    <div class="alert-error">
                        <?= htmlspecialchars($_GET['err']) ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['ok'])): ?>
                    <div class="alert-success-box">
                        <strong>¡Cuenta creada con éxito!</strong> Ya puedes ingresar con tu número de documento y contraseña.
                        <div style="margin-top: 10px;">
                            <a href="login.php" class="btn-primary" style="display:inline-block; text-align:center; text-decoration:none;">Ir a Iniciar Sesión</a>
                        </div>
                    </div>
                <?php else: ?>
                    <form action="../controllers/ctrregistro.php" method="POST" class="auth-form">
                        
                        <div class="form-row-2">
                            <div class="input-group">
                                <label for="nombres">Nombres *</label>
                                <input type="text" id="nombres" name="nombres" placeholder="Ej: Cristian José" required>
                            </div>
                            <div class="input-group">
                                <label for="apellidos">Apellidos *</label>
                                <input type="text" id="apellidos" name="apellidos" placeholder="Ej: Páez Guío" required>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="input-group">
                                <label for="documento">Número de Documento *</label>
                                <input type="text" id="documento" name="documento" placeholder="Ej: 1098765432" required>
                            </div>
                            <div class="input-group">
                                <label for="ficha_formacion">Número de Ficha *</label>
                                <input type="text" id="ficha_formacion" name="ficha_formacion" placeholder="Ej: 3535013" required>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="input-group">
                                <label for="correo">Correo Electrónico *</label>
                                <input type="email" id="correo" name="correo" placeholder="aprendiz@soy.sena.edu.co" required>
                            </div>
                            <div class="input-group">
                                <label for="telefono">Teléfono / Celular</label>
                                <input type="text" id="telefono" name="telefono" placeholder="Ej: 3101234567">
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="input-group">
                                <label for="password">Contraseña *</label>
                                <input type="password" id="password" name="password" placeholder="Mínimo 6 caracteres" required>
                            </div>
                            <div class="input-group">
                                <label for="confirmar_password">Confirmar Contraseña *</label>
                                <input type="password" id="confirmar_password" name="confirmar_password" placeholder="Repite tu contraseña" required>
                            </div>
                        </div>

                        <button type="submit" name="btn_registro" class="btn-primary">
                            Crear Cuenta
                        </button>
                    </form>
                <?php endif; ?>

                <div class="form-footer">
                    <p>¿Ya tienes cuenta? <a href="login.php" class="link-register">Inicia sesión aquí</a></p>
                </div>
            </div>
        </section>
    </main>

</body>
</html>