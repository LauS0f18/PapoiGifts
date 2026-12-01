<?php
// Acceso: inicio de sesión y registro en una sola pantalla (ruta /login).
// Las dos formas viven en paneles que se deslizan con las pestañas; no hay cambio de ruta.
// Variables que recibe del controlador:
//   $csrf_token (string), $modo ('login'|'registro'), $error (string|null),
//   $nombre (string|null), $correo (string|null)
$modo    = ($modo ?? 'login') === 'registro' ? 'registro' : 'login';
$esReg   = $modo === 'registro';
$titulo  = 'Acceso - PapoiGift';
$scripts = ['/js/auth/auth.js', '/js/auth/login.js', '/js/auth/registro.js'];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/logo.php';
?>

<main class="login-wrapper">

    <div class="login-intro" id="auth-intro"
        data-login-titulo="Qué bueno verte de nuevo"
        data-login-texto="Inicia sesión para continuar."
        data-registro-titulo="Crea tu cuenta"
        data-registro-texto="Regístrate para organizar tus intercambios.">
        <h1><?= $esReg ? 'Crea tu cuenta' : 'Qué bueno verte de nuevo' ?></h1>
        <p><?= $esReg ? 'Regístrate para organizar tus intercambios.' : 'Inicia sesión para continuar.' ?></p>
    </div>

    <div class="login-card">

        <div class="tabs-container" id="auth-tabs" role="tablist" aria-label="Acceso" data-modo="<?= $modo ?>">
            <span class="tab-indicator" aria-hidden="true"></span>
            <button type="button" class="tab-btn<?= $esReg ? '' : ' active' ?>" id="tab-login" role="tab"
                data-modo="login" aria-controls="pane-login" aria-selected="<?= $esReg ? 'false' : 'true' ?>">Iniciar Sesión</button>
            <button type="button" class="tab-btn<?= $esReg ? ' active' : '' ?>" id="tab-registro" role="tab"
                data-modo="registro" aria-controls="pane-registro" aria-selected="<?= $esReg ? 'true' : 'false' ?>">Registrarse</button>
        </div>

        <div class="auth-viewport" id="auth-viewport">
            <div class="auth-track" id="auth-track" data-modo="<?= $modo ?>">

                <!-- Panel: iniciar sesión -->
                <section class="auth-pane" id="pane-login" role="tabpanel" aria-labelledby="tab-login"
                    <?= $esReg ? 'inert aria-hidden="true"' : '' ?>>
                    <form action="/login" method="POST" class="login-form" data-form="login">

                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

                        <?php if (!$esReg && !empty($error)): ?>
                            <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($mensaje)): ?>
                            <div class="alert-success" role="status"><?= htmlspecialchars($mensaje) ?></div>
                        <?php endif; ?>

                        <div class="input-group">
                            <label for="login_correo">Correo electrónico</label>
                            <input
                                type="email"
                                id="login_correo"
                                name="correo"
                                placeholder="nombre@ejemplo.com"
                                value="<?= $esReg ? '' : htmlspecialchars($correo ?? '') ?>"
                                required
                                autocomplete="email">
                        </div>

                        <div class="input-group">
                            <label for="login_password">Contraseña</label>
                            <input
                                type="password"
                                id="login_password"
                                name="password"
                                placeholder="••••••••••"
                                required
                                autocomplete="current-password">
                        </div>

                        <div class="forgot-password-wrapper">
                            <a href="/recuperar-password" class="forgot-link">¿Olvidaste tu contraseña?</a>
                        </div>

                        <button type="submit" class="btn-primary btn-block">Iniciar Sesión</button>
                    </form>
                </section>

                <!-- Panel: registrarse (se envía también a /login con accion=registro) -->
                <section class="auth-pane" id="pane-registro" role="tabpanel" aria-labelledby="tab-registro"
                    <?= $esReg ? '' : 'inert aria-hidden="true"' ?>>
                    <form action="/login" method="POST" class="login-form" data-form="registro">

                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                        <input type="hidden" name="accion" value="registro">

                        <?php if ($esReg && !empty($error)): ?>
                            <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <div class="input-group">
                            <label for="reg_nombre">Nombre completo</label>
                            <input
                                type="text"
                                id="reg_nombre"
                                name="nombre"
                                placeholder="Tu nombre y apellido"
                                value="<?= $esReg ? htmlspecialchars($nombre ?? '') : '' ?>"
                                required
                                maxlength="100"
                                autocomplete="name">
                        </div>

                        <div class="input-group">
                            <label for="reg_correo">Correo electrónico</label>
                            <input
                                type="email"
                                id="reg_correo"
                                name="correo"
                                placeholder="nombre@ejemplo.com"
                                value="<?= $esReg ? htmlspecialchars($correo ?? '') : '' ?>"
                                required
                                maxlength="150"
                                autocomplete="email">
                        </div>

                        <div class="input-group">
                            <label for="reg_password">Contraseña</label>
                            <input
                                type="password"
                                id="reg_password"
                                name="password"
                                placeholder="Crea una contraseña"
                                required
                                minlength="8"
                                autocomplete="new-password">
                            <small class="input-hint">Usa al menos 8 caracteres.</small>
                        </div>

                        <button type="submit" class="btn-primary btn-block">Crear cuenta</button>
                    </form>
                </section>

            </div>
        </div>

    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>