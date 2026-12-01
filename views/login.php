<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingreso Aprendiz - Fichas Almuerzo SENA</title>
    <link rel="stylesheet" href="../styles.css">
    <!-- Fuente moderna similar a la del prototipo -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-body">

    <main class="login-container">
        <!-- Panel Izquierdo: Verde oscuro institucional -->
        <section class="login-banner">
            <div class="banner-header">
                <span class="badge-sena">SENA</span>
                <span class="badge-subtitle">Bienestar al Aprendiz</span>
            </div>

            <div class="banner-content">
                <h1>Almuerzos<br>Subsidiados<br><span class="price-highlight">$2.000 COP</span></h1>
                <p>Reserva tu ficha diaria de manera rápida, segura y evita filas innecesarias.</p>
            </div>

            <div class="banner-footer">
                <div class="info-pill">
                    <span>Horario de reserva: 8:00 AM - 11:30 AM</span>
                </div>
            </div>
        </section>

        <!-- Panel Derecho: Formulario de Ingreso -->
        <section class="login-form-section">
            <div class="form-wrapper">
                <h2>Ingreso Aprendiz</h2>
                <p class="form-subtitle">Ingresa tus credenciales para solicitar tu ficha</p>

                <!-- Aquí podrás mostrar mensajes de error desde PHP -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert-error">
                        Documento o contraseña incorrectos.
                    </div>
                <?php endif; ?>

              <form action="../controllers/ctrlogin.php" method="POST" class="auth-form">
                    <div class="input-group">
                        <label for="documento">Número de Documento</label>
                        <input 
                            type="text" 
                            id="documento" 
                            name="documento" 
                            placeholder="Ej: 1098765432" 
                            required
                            autocomplete="username">
                    </div>

                    <div class="input-group">
                        <div class="label-row">
                            <label for="password">Contraseña</label>
                            <a href="recuperar.php" class="link-forgot">¿Olvidaste tu contraseña?</a>
                        </div>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="••••••••" 
                            required
                            autocomplete="current-password">
                    </div>

                    <button type="submit" name="btn_login" class="btn-primary">
                        Ingresar
                    </button>
                </form>

                <div class="form-footer">
                    <p>¿Aún no tienes cuenta? <a href="registro.php" class="link-register">Regístrate aquí</a></p>
                </div>
            </div>
        </section>
    </main>

</body>
</html>