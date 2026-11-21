<?php
// Vista de registro.
// Variables que recibe del controlador:
//   $csrf_token (string), $error (string|null), $nombre (string|null), $correo (string|null)
$titulo = 'Registrarse - PapoiGift';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/logo.php';
?>
 
<main class="login-wrapper">

    <div class="login-intro">
        <h1>Crea tu cuenta</h1>
        <p>Regístrate para organizar tus intercambios.</p>
    </div>

    <div class="login-card">

        <div class="tabs-container">
            <a href="/login" class="tab-btn">Iniciar Sesión</a>
            <button type="button" class="tab-btn active">Registrarse</button>
        </div>

        <form action="/registro" method="POST" class="login-form">
 
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
 
            <?php if (!empty($error)): ?>
                <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
 
            <div class="input-group">
                <label for="nombre">Nombre completo</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    placeholder="Tu nombre y apellido"
                    value="<?= htmlspecialchars($nombre ?? '') ?>"
                    required
                    maxlength="100"
                    autocomplete="name"
                >
            </div>
 
            <div class="input-group">
                <label for="correo">Correo electrónico</label>
                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="nombre@ejemplo.com"
                    value="<?= htmlspecialchars($correo ?? '') ?>"
                    required
                    maxlength="150"
                    autocomplete="email"
                >
            </div>
 
            <div class="input-group">
                <label for="password">Contraseña</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Crea una contraseña"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
                <small class="input-hint">Usa al menos 8 caracteres.</small>
            </div>
 
            <button type="submit" class="submit-btn register-submit-btn">Crear cuenta</button>
        </form>
 
    </div>
</main>
 
<?php require __DIR__ . '/../layouts/footer.php'; ?>