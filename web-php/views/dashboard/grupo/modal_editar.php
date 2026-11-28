<?php
// Modal "Editar grupo" (se incluye desde grupo.php).
// Variables: $grupo (array), $csrf_token (string), $error_editar (string|null),
//            $nombre_old (string|null), $e (closure)
/** @var array $grupo */
/** @var string $csrf_token */
/** @var Closure $e */
$error_editar = $error_editar ?? null;
$valor_nombre = ($nombre_old ?? '') !== '' ? $nombre_old : ($grupo['nombre_grupo'] ?? '');
?>
<div class="modal-backdrop<?= $error_editar ? ' is-open' : '' ?>" id="modal-editar-grupo" data-modal>
    <div class="modal-card modal-card-sm" role="dialog" aria-modal="true" aria-labelledby="modal-editar-titulo">
        <div class="modal-header">
            <h2 id="modal-editar-titulo" class="modal-title">Editar grupo</h2>
            <p class="modal-subtitle">Cambia el nombre con el que se identifica tu grupo.</p>
        </div>

        <form action="/grupos/<?= (int)$grupo['id_grupo'] ?>/editar" method="POST" class="modal-form">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">

            <?php if ($error_editar): ?>
                <div class="alert-error" role="alert"><?= $e($error_editar) ?></div>
            <?php endif; ?>

            <div class="input-group">
                <label for="editar_nombre_grupo">Nombre del grupo</label>
                <input
                    type="text"
                    id="editar_nombre_grupo"
                    name="nombre_grupo"
                    placeholder="Por ejemplo, Intercambio Navidad"
                    required
                    maxlength="100"
                    value="<?= $e($valor_nombre) ?>">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" data-cerrar-modal>Cancelar</button>
                <button type="submit" class="btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span>Guardar cambios</span>
                </button>
            </div>
        </form>
    </div>
</div>
