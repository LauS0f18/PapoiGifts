<?php
// Administrar grupo (GET /grupos/{id}).
// Cada pestaña es un parcial en views/dashboard/grupo/ (un archivo por módulo).
// Variables que recibe del controlador:
//   $grupo (array): id_grupo, nombre_grupo, tematica|null, estado ('en_curso'|'sin_sorteo')
//   $participantes (array): id_participante, nombre, correo, estado ('confirmado'|'pendiente')
//   $csrf_token (string)
$titulo       = ($grupo['nombre_grupo'] ?? 'Grupo') . ' - PapoiGift';
$paginaActiva = 'grupos';
$estilos      = ['/css/grupo.css'];
$scripts = ['/js/grupo/grupo.js', '/js/grupo/sorteo_activo.js', '/js/grupo/sorteo_nuevo.js', '/js/grupo/vista_previa_correo.js', '/js/comun/tabs.js'];
$e = fn($v) => htmlspecialchars((string)($v ?? ''));

$activo = ($grupo['estado'] ?? '') === 'en_curso';
$total  = count($participantes ?? []);

// Mensaje de la última acción (se muestra una sola vez, en la pestaña que corresponda).
$flash = $_SESSION['flash_participantes'] ?? null;
unset($_SESSION['flash_participantes']);

require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>

<div class="group-page">

  <section class="group-header">
    <div class="group-header-top">
      <div class="group-title-block">
                <div class="group-title-row">
          <h1 class="group-title"><?= $e($grupo['nombre_grupo'] ?? '') ?></h1>
          <button type="button" class="btn-icon-edit" data-abrir-modal="modal-editar-grupo"
                  aria-label="Editar nombre del grupo" title="Editar nombre">
            <i class="bi bi-pencil-fill" aria-hidden="true"></i>
          </button>
        </div>
        <p class="group-meta"><?= $total ?>/50 participantes · <?= $e($grupo['tematica'] ?? 'Sin temática') ?></p>
      </div>
      <div class="group-actions">
        <span class="badge <?= $activo ? 'badge-activo' : 'badge-no-activo' ?>"><?= $activo ? 'Activo' : 'No activo' ?></span>
        <button type="button" class="btn-danger-outline btn-sm" data-abrir-modal="modal-eliminar-grupo"
          <?= $activo ? 'disabled title="No puedes eliminar un grupo con un sorteo activo"' : '' ?>>
          <i class="bi bi-trash" aria-hidden="true"></i> Eliminar
        </button>
      </div>
    </div>

    <!-- Pestañas: data-panel apunta al id del panel que muestran -->
    <nav class="tabs" role="tablist" aria-label="Secciones del grupo">
      <button type="button" class="tab active" role="tab" aria-selected="true" data-panel="panel-participantes"><i class="bi bi-people"></i> Participantes</button>

      <?php if ($activo): ?>
        <button type="button" class="tab" role="tab" aria-selected="false" data-panel="panel-sorteo-activo"><i class="bi bi-gift-fill"></i> Sorteo activo</button>
      <?php else: ?>
        <button type="button" class="tab" role="tab" aria-selected="false" data-panel="panel-sorteo-nuevo"><i class="bi bi-gift"></i> Nuevo sorteo</button>
      <?php endif; ?>

      <button type="button" class="tab" role="tab" aria-selected="false" data-panel="panel-historial"><i class="bi bi-arrow-clockwise"></i> Historial</button>
    </nav>
  </section>

  <section class="group-panel">

    <div class="tab-panel" id="panel-participantes" role="tabpanel">
      <?php require __DIR__ . '/grupo/participantes.php'; ?>
    </div>

    <?php if ($activo): ?>
      <div class="tab-panel" id="panel-sorteo-activo" role="tabpanel" hidden>
        <?php require __DIR__ . '/grupo/sorteo_activo.php'; ?>
      </div>
    <?php else: ?>
      <div class="tab-panel" id="panel-sorteo-nuevo" role="tabpanel" hidden>
        <?php require __DIR__ . '/grupo/sorteo_nuevo.php'; ?>
      </div>
    <?php endif; ?>

    <div class="tab-panel" id="panel-historial" role="tabpanel" hidden>
      <?php require __DIR__ . '/grupo/historial.php'; ?>
    </div>

  </section>
</div>
<?php require __DIR__ . '/grupo/modal_editar.php'; ?>
<?php require __DIR__ . '/grupo/modal_eliminar.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>