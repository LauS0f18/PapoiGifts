<?php
// Vista de recuperar cuenta.
// Variables que recibe del controlador:
//   $csrf_token (string)      Token CSRF de la sesión.
//   $error      (string|null) Error de validación (por ejemplo, correo con formato inválido).
//   $mensaje    (string|null) Mensaje de éxito tras enviar la solicitud.
//   $correo     (string|null) Correo escrito, para conservarlo si hay error.
$titulo = 'Recuperar contraseña - PapoiGift';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/logo.php';
?>
<main class="login-wrapper">

    <!-- Tarjeta blanca central de recuperación -->
    <div class="login-card forgot-card">

        <!-- Formulario de recuperación -->
        <form action="/recuperar-password" method="POST" class="login-form forgot-form">

            <!-- Token CSRF opcional -->
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <!-- Títulos e instrucciones -->
            <div class="login-intro forgot-intro" style="position: static; width: 100%;">
                <h1>¿Olvidaste tu contraseña?</h1>
                <p>Escribe tu correo y te enviaremos un enlace<br>para restablecer tu contraseña.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($mensaje)): ?>
                <div class="alert-success" role="status"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <!-- Campo de Correo Electrónico -->
            <div class="input-group">
                <label for="correo">Correo electrónico</label>
                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="nombre@ejemplo.com"
                    value="<?= htmlspecialchars($correo ?? '') ?>"
                    required
                    autocomplete="email">
            </div>

            <!-- Botón de Envío Principal -->
            <button type="submit" class="submit-btn register-submit-btn">Enviar enlace de recuperación</button>

            <!-- Botón para volver al login -->
            <a href="/login" class="back-btn">Volver a Iniciar Sesión</a>
        </form>

    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>