<?php
// Barra superior. Sin sesión muestra solo la marca; con sesión agrega
// el enlace "Mis grupos" y el menú del usuario.
// Variable opcional: $paginaActiva (string, p. ej. 'grupos').
$haySesion     = isset($_SESSION['id_usuario']);
$nombreUsuario = $_SESSION['nombre'] ?? 'Mi cuenta';
$paginaActiva  = $paginaActiva ?? '';
$correoUsuario = $_SESSION['correo'] ?? '';
if ($haySesion && !in_array('/js/comun/cuenta.js', $scripts ?? [], true)) {
    $scripts[] = '/js/comun/cuenta.js'; // menú de cuenta: cambiar credenciales / eliminar cuenta
}
?>
<header class="main-header">
    <a href="/grupos" class="brand-logo">
        <img src="/img/logo_horizontal.png" alt="PapoiGift">
    </a>

    <?php if ($haySesion): ?>
        <nav class="main-nav">
            <details class="user-menu">
                <summary>
                    <span class="user-avatar"><i class="bi bi-person-fill"></i></span>
                    <span class="user-name"><?= htmlspecialchars($nombreUsuario) ?></span>
                    <i class="bi bi-chevron-down"></i>
                </summary>
                <div class="user-menu-list">
                    <button type="button" data-cuenta-abrir="credenciales">
                        <i class="bi bi-key" aria-hidden="true"></i> Cambiar credenciales
                    </button>
                    <button type="button" class="user-menu-danger" data-cuenta-abrir="eliminar">
                        <i class="bi bi-trash" aria-hidden="true"></i> Eliminar cuenta
                    </button>
                    <hr class="user-menu-sep">
                    <a href="/logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Cerrar sesión</a>
                </div>
            </details>
        </nav>
    <?php endif; ?>
</header>

<?php if ($haySesion): ?>
<!-- Modal: cambiar credenciales (correo y/o contraseña). Lo controla public/js/cuenta.js -->
<div class="modal-backdrop" id="modal-cuenta-credenciales" data-cuenta-modal>
    <div class="modal-card modal-card-sm" role="dialog" aria-modal="true" aria-labelledby="modal-cuenta-credenciales-titulo">
        <div class="modal-header">
            <h2 id="modal-cuenta-credenciales-titulo" class="modal-title">Cambiar credenciales</h2>
            <p class="modal-subtitle">Actualiza tu correo o tu contraseña. Escribe tu contraseña actual para confirmar.</p>
        </div>
        <form action="/cuenta/credenciales" method="POST" class="modal-form" id="form-cuenta-credenciales" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Session::tokenCsrf()) ?>">
            <div class="alert-error" role="alert" data-cuenta-error hidden></div>
            <div class="alert-success" role="status" data-cuenta-exito hidden></div>

            <div class="input-group">
                <label for="cuenta_correo">Correo electrónico</label>
                <input type="email" id="cuenta_correo" name="correo" maxlength="150" autocomplete="email"
                       placeholder="nombre@ejemplo.com" value="<?= htmlspecialchars($correoUsuario) ?>">
            </div>
            <div class="input-group">
                <label for="cuenta_password_nueva">Nueva contraseña</label>
                <input type="password" id="cuenta_password_nueva" name="password_nueva" autocomplete="new-password"
                       placeholder="Déjala en blanco para conservar la actual">
                <small class="input-hint">Usa al menos 8 caracteres.</small>
            </div>
            <div class="input-group">
                <label for="cuenta_password_confirmar">Confirmar nueva contraseña</label>
                <input type="password" id="cuenta_password_confirmar" name="password_confirmar" autocomplete="new-password">
            </div>
            <div class="input-group">
                <label for="cuenta_password_actual">Contraseña actual</label>
                <input type="password" id="cuenta_password_actual" name="password_actual" autocomplete="current-password" required>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" data-cuenta-cerrar>Cancelar</button>
                <button type="submit" class="btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span data-cuenta-texto-enviar>Guardar cambios</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: eliminar cuenta -->
<div class="modal-backdrop" id="modal-cuenta-eliminar" data-cuenta-modal>
    <div class="modal-card modal-card-sm" role="alertdialog" aria-modal="true" aria-labelledby="modal-cuenta-eliminar-titulo">
        <div class="modal-header">
            <h2 id="modal-cuenta-eliminar-titulo" class="modal-title">Eliminar cuenta</h2>
            <p class="modal-subtitle">Esta acción no se puede deshacer.</p>
        </div>
        <form action="/cuenta/eliminar" method="POST" class="modal-form" id="form-cuenta-eliminar" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Session::tokenCsrf()) ?>">
            <div class="info-banner info-banner-danger" role="note">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <p>Se borrarán de forma permanente tu cuenta, tus grupos, sus participantes, intercambios e historial.</p>
            </div>
            <div class="alert-error" role="alert" data-cuenta-error hidden></div>

            <div class="input-group">
                <label for="cuenta_eliminar_password">Contraseña</label>
                <input type="password" id="cuenta_eliminar_password" name="password_actual" autocomplete="current-password" required>
            </div>
            <label class="check-line">
                <input type="checkbox" name="confirmar" value="1" required>
                <span>Entiendo que se borrará todo y no se podrá recuperar.</span>
            </label>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" data-cuenta-cerrar>Cancelar</button>
                <button type="submit" class="btn-danger">
                    <i class="bi bi-trash-fill" aria-hidden="true"></i>
                    <span data-cuenta-texto-enviar>Eliminar mi cuenta</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>