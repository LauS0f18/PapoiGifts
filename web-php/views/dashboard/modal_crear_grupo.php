<?php
// Modal "Crear nuevo grupo" (se incluye desde grupos.php).
// Variables (vienen de grupos.php / GrupoController::index):
//   $csrf_token (string), $error_grupo (string|null), $nombre_grupo_old (string|null), $e (closure)
$error_grupo      = $error_grupo ?? null;
$nombre_grupo_old = $nombre_grupo_old ?? '';
?>
<div class="modal-backdrop<?= $error_grupo ? ' is-open' : '' ?>" id="modal-crear-grupo">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-crear-grupo-titulo">
        <div class="modal-header">
            <h2 id="modal-crear-grupo-titulo" class="modal-title">Crear nuevo grupo</h2>
            <p class="modal-subtitle">Las mejores sorpresas comienzan con buena compañía.</p>
        </div>

        <form action="/grupos" method="POST" class="modal-form">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
            <?php if ($error_grupo): ?>
                <div class="alert-error" role="alert"><?= $e($error_grupo) ?></div>
            <?php endif; ?>
            <div class="input-group">
                <label for="nombre_grupo">Nombre del grupo</label>
                <input
                    type="text"
                    id="nombre_grupo"
                    name="nombre_grupo"
                    placeholder="Por ejemplo, Intercambio Navidad"
                    required
                    maxlength="100">
                    value="<?= $e($nombre_grupo_old) ?>"
            </div>

            <div class="members-section">
                <div class="members-header">
                    <span class="members-title">Integrantes iniciales</span>
                    <span class="members-counter" id="contador-integrantes">1/50</span>
                </div>

                <div class="members-list" id="lista-integrantes">
                    <div class="member-row">
                        <div class="input-group">
                            <label for="integrante_nombre_0">Nombre</label>
                            <input
                                type="text"
                                id="integrante_nombre_0"
                                name="integrantes[0][nombre]"
                                placeholder="Nombre"
                                maxlength="100">
                        </div>

                        <div class="input-group">
                            <label for="integrante_correo_0">Correo electrónico</label>
                            <input
                                type="email"
                                id="integrante_correo_0"
                                name="integrantes[0][correo]"
                                placeholder="correo@ejemplo.com"
                                maxlength="150">
                        </div>

                        <button type="button" class="btn-icon-remove" aria-label="Eliminar integrante">
                            <span class="icon-trash" aria-hidden="true"></span>
                        </button>
                    </div>
                </div>

                <button type="button" class="btn-link-add" id="btn-agregar-integrante">
                    <span class="icon-plus" aria-hidden="true"></span>
                    <span>Agregar integrante</span>
                </button>
            </div>

            <div class="info-banner" role="note">
                <span class="icon-mail" aria-hidden="true"></span>
                <p>Cada integrante recibirá una invitación para confirmar su participación</p>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" id="btn-cancelar-modal-grupo">Cancelar</button>
                <button type="submit" class="btn-primary">
                    <span class="icon-send" aria-hidden="true"></span>
                    <span>Guardar y enviar confirmaciones</span>
                </button>
            </div>
        </form>
    </div>
</div>