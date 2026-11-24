<?php
// Vista para crear una contraseña nueva con el token recibido por correo.
// Variables que recibe del controlador:
//   $csrf_token (string), $token (string), $token_invalido (bool), $error (string|null), $exito (string|null)
$titulo = 'Nueva contraseña - PapoiGift';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/logo.php';
?>
<main class="login-wrapper">
    <div class="login-card forgot-card">

        <?php if (!empty($exito)): ?>
            <div class="login-form forgot-form">
                <div class="login-intro forgot-intro" style="position: static; width: 100%;">
                    <h1>¡Listo!</h1>
                </div>
                <div class="alert-success" role="status"><?= htmlspecialchars($exito) ?></div>
                <a href="/login" class="submit-btn register-submit-btn" style="text-align:center; text-decoration:none;">Iniciar sesión</a>
            </div>
        <?php elseif (!empty($token_invalido)): ?>
            <div class="login-form forgot-form">
                <div class="login-intro forgot-intro" style="position: static; width: 100%;">
                    <h1>Enlace no válido</h1>
                    <p>Este enlace ya se usó o venció.<br>Solicita uno nuevo para continuar.</p>
                </div>
                <a href="/recuperar-password" class="submit-btn register-submit-btn" style="text-align:center; text-decoration:none;">Solicitar otro enlace</a>
                <a href="/login" class="back-btn">Volver a Iniciar Sesión</a>
            </div>
        <?php else: ?>
            <form action="/restablecer-password/<?= htmlspecialchars(rawurlencode($token)) ?>" method="POST"
                  class="login-form forgot-form" id="form-restablecer" novalidate>

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

                <div class="login-intro forgot-intro" style="position: static; width: 100%;">
                    <h1>Crea tu nueva contraseña</h1>
                    <p>Escribe una contraseña de al menos 8 caracteres.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="input-group">
                    <label for="password">Contraseña nueva</label>
                    <input type="password" id="password" name="password" placeholder="Crea una contraseña"
                           required minlength="8" autocomplete="new-password">
                </div>

                <div class="input-group">
                    <label for="password_confirmar">Confirmar contraseña</label>
                    <input type="password" id="password_confirmar" name="password_confirmar"
                           placeholder="Repite la contraseña" required minlength="8" autocomplete="new-password">
                </div>

                <button type="submit" class="submit-btn register-submit-btn">Guardar contraseña</button>
                <a href="/login" class="back-btn">Volver a Iniciar Sesión</a>
            </form>
        <?php endif; ?>

    </div>
</main>
<?php
$scripts = ['/js/restablecer.js'];
require __DIR__ . '/../layouts/footer.php';
?>