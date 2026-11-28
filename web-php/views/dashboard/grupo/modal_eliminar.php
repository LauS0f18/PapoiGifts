<?php
// Modal "Eliminar grupo" (se incluye desde grupo.php).
// Variables: $grupo (array), $csrf_token (string), $e (closure)
/** @var array $grupo */
/** @var string $csrf_token */
/** @var Closure $e */
?>
<div class="modal-backdrop" id="modal-eliminar-grupo" data-modal>
    <div class="modal-card modal-card-sm" role="alertdialog" aria-modal="true" aria-labelledby="modal-eliminar-titulo">
        <div class="modal-header">
            <h2 id="modal-eliminar-titulo" class="modal-title">Eliminar grupo</h2>
            <p class="modal-subtitle">¿Seguro que quieres eliminar «<?= $e($grupo['nombre_grupo']) ?>»?</p>
        </div>

        <form action="/grupos/<?= (int)$grupo['id_grupo'] ?>/eliminar" method="POST" class="modal-form">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">

            <div class="info-banner info-banner-danger" role="note">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <p>Se borrarán sus participantes, sorteos e historial. Esta acción no se puede deshacer.</p>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" data-cerrar-modal>Cancelar</button>
                <button type="submit" class="btn-danger">
                    <i class="bi bi-trash-fill" aria-hidden="true"></i>
                    <span>Sí, eliminar grupo</span>
                </button>
            </div>
        </form>
    </div>
</div>
