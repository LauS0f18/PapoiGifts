<?php
// Vista de inicio de sesión.
// Variables que recibe del controlador:
//   $csrf_token (string), $error (string|null), $correo (string|null)
$titulo = 'Iniciar sesión - PapoiGift';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/logo.php';
?>

<main class="login-wrapper">

    <div class="login-intro">
        <h1>Qué bueno verte de nuevo</h1>
        <p>Inicia sesión para continuar.</p>
    </div>

    <div class="login-card">

        <div class="tabs-container">
            <button type="button" class="tab-btn active">Iniciar Sesión</button>
            <a href="/registro" class="tab-btn">Registrarse</a>
        </div>

        <form action="/login" method="POST" class="login-form">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <?php if (!empty($error)): ?>
                <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="input-group">
                <label for="correo">Correo electrónico</label>
                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="nombre@ejemplo.com"
                    value="<?= htmlspecialchars($correo ?? '') ?>"
                    required
                    autocomplete="email"
                >
            </div>

            <div class="input-group">
                <label for="password">Contraseña</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="••••••••••"
                    required
                    autocomplete="current-password"
                >
            </div>

            <div class="forgot-password-wrapper">
                <a href="/recuperar-password" class="forgot-link">¿Olvidaste tu contraseña?</a>
            </div>

            <button type="submit" class="submit-btn">Iniciar Sesión</button>
        </form>

    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>