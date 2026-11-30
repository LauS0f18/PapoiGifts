<?php
// Panel "Participantes": mensajes, buscador, botón de agregar, tabla y modales (agregar / editar / eliminar).
// Variables (vienen de grupo.php):
//   $grupo (array)          id_grupo, nombre_grupo, ...
//   $participantes (array)  id_participante, nombre, correo, estado ('confirmado'|'pendiente')
//   $csrf_token (string), $activo (bool: sorteo en curso), $e (closure para escapar texto)
// La lógica está en ParticipanteController; el comportamiento (buscador, modales) en js/participantes.js.
$scripts[] = '/js/participantes.js';

$idGrupo = (int) $grupo['id_grupo'];
$limite  = Participante::LIMITE_POR_GRUPO;
$total   = count($participantes ?? []);
$lleno   = $total >= $limite;

// Mensaje de la última acción (se muestra una sola vez).
$flash = $_SESSION['flash_participantes'] ?? null;
unset($_SESSION['flash_participantes']);
?>
<div id="participantes-root" data-grupo-id="<?= $idGrupo ?>" data-base="/grupos/<?= $idGrupo ?>/participantes">

  <?php if ($flash): ?>
    <div class="<?= $flash['tipo'] === 'ok' ? 'alert-success' : 'alert-error' ?>" role="<?= $flash['tipo'] === 'ok' ? 'status' : 'alert' ?>">
      <?= $e($flash['mensaje']) ?>
    </div>
  <?php endif; ?>

  <div class="group-toolbar">
    <label class="search-box" for="buscar-participante">
      <input id="buscar-participante" type="search" placeholder="Buscar participante" aria-label="Buscar participante" autocomplete="off">
      <i class="bi bi-search search-icon" aria-hidden="true"></i>
    </label>

    <button type="button" class="btn-primary" id="btn-agregar-participante" data-part-crear
      <?= $lleno ? 'disabled title="El grupo ya tiene el máximo de ' . $limite . ' participantes"' : '' ?>>
      <i class="bi bi-plus-lg" aria-hidden="true"></i>
      <span>Agregar participante</span>
    </button>
  </div>

  <?php if ($lleno): ?>
    <p class="group-meta">El grupo llegó al máximo de <?= $limite ?> participantes. Da de baja a alguien para agregar a otra persona.</p>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="participants-table">
      <thead>
        <tr>
          <th scope="col">Nombre</th>
          <th scope="col">Correo electrónico</th>
          <th scope="col">Estado</th>
          <th scope="col">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($participantes ?? []) as $p): ?>
          <?php $conf = $p['estado'] === 'confirmado'; ?>
          <tr data-participante data-id="<?= (int) $p['id_participante'] ?>"
              data-nombre="<?= $e($p['nombre']) ?>" data-correo="<?= $e($p['correo']) ?>"
              data-estado="<?= $conf ? 'confirmado' : 'pendiente' ?>">
            <td><?= $e($p['nombre']) ?></td>
            <td><?= $e($p['correo']) ?></td>
            <td>
              <span class="badge badge-sm <?= $conf ? 'badge-activo' : 'badge-no-activo' ?>"><?= $conf ? 'Confirmado' : 'Pendiente' ?></span>
            </td>
            <td>
              <div class="row-actions">
                <button type="button" class="action-icon" data-part-editar
                        data-id="<?= (int) $p['id_participante'] ?>" data-nombre="<?= $e($p['nombre']) ?>" data-correo="<?= $e($p['correo']) ?>"
                        aria-label="Editar a <?= $e($p['nombre']) ?>" title="Editar">
                  <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                </button>

                <form action="/grupos/<?= $idGrupo ?>/participantes/<?= (int) $p['id_participante'] ?>/reenviar" method="POST" style="margin:0">
                  <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
                  <button type="submit" class="action-icon" aria-label="Reenviar invitación a <?= $e($p['nombre']) ?>"
                          title="<?= $conf ? 'Ya confirmó su participación' : 'Reenviar invitación' ?>" <?= $conf ? 'disabled' : '' ?>>
                    <i class="bi bi-envelope-fill" aria-hidden="true"></i>
                  </button>
                </form>

                <button type="button" class="action-icon" data-part-eliminar
                        data-id="<?= (int) $p['id_participante'] ?>" data-nombre="<?= $e($p['nombre']) ?>"
                        aria-label="Eliminar a <?= $e($p['nombre']) ?>"
                        title="<?= !empty($activo) ? 'No se puede dar de baja con un sorteo activo' : 'Eliminar' ?>"
                        <?= !empty($activo) ? 'disabled' : '' ?>>
                  <i class="bi bi-trash-fill" aria-hidden="true"></i>
                </button>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>

        <?php if (empty($participantes)): ?>
          <tr><td colspan="4">Aún no hay participantes. Agrega el primero.</td></tr>
        <?php endif; ?>

        <tr id="participantes-sin-resultados" hidden>
          <td colspan="4">Ningún participante coincide con tu búsqueda.</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<<<<<<< HEAD
<div class="table-responsive">
  <table class="participants-table">
    <thead>
      <tr>
        <th scope="col">Nombre</th>
        <th scope="col">Correo electrónico</th>
        <th scope="col">Estado</th>
        <th scope="col">Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach (($participantes ?? []) as $p): ?>
        <?php $conf = $p['estado'] === 'confirmado'; ?>
        <tr>
          <td><?= $e($p['nombre']) ?></td>
          <td><?= $e($p['correo']) ?></td>
          <td>
            <span class="badge badge-sm <?= $conf ? 'badge-activo' : 'badge-no-activo' ?>"><?= $conf ? 'Confirmado' : 'Pendiente' ?></span>
          </td>
          <td>
            <div class="row-actions">
              <button type="button" class="action-icon" aria-label="Editar participante"><i class="bi bi-pencil-fill"></i></button>
              <form action="/grupos/<?= (int)$grupo['id_grupo'] ?>/participantes/<?= (int)$p['id_participante'] ?>/reenviar" method="POST" style="display:contents">
                <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
                <button type="submit" class="action-icon" aria-label="Reenviar invitación"><i class="bi bi-envelope-fill"></i></button>
              </form>
              <button type="button" class="action-icon" aria-label="Eliminar participante"><i class="bi bi-trash-fill"></i></button>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($participantes)): ?>
        <tr>
          <td colspan="4">Aún no hay participantes. Agrega el primero.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
=======
<!-- Modal: agregar participante -->
<div class="modal-backdrop" id="modal-part-crear" data-modal>
  <div class="modal-card modal-card-sm" role="dialog" aria-modal="true" aria-labelledby="modal-part-crear-titulo">
    <div class="modal-header">
      <h2 id="modal-part-crear-titulo" class="modal-title">Agregar participante</h2>
      <p class="modal-subtitle">Le enviaremos un correo para que confirme su participación. No necesita crear una cuenta.</p>
    </div>
    <form action="/grupos/<?= $idGrupo ?>/participantes" method="POST" class="modal-form" id="form-crear-participante" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
      <div class="alert-error" role="alert" data-part-error hidden></div>
      <div class="input-group">
        <label for="crear_nombre">Nombre</label>
        <input type="text" id="crear_nombre" name="nombre" maxlength="100" required autocomplete="off" placeholder="Nombre del participante">
      </div>
      <div class="input-group">
        <label for="crear_correo">Correo electrónico</label>
        <input type="email" id="crear_correo" name="correo" maxlength="150" required autocomplete="off" placeholder="correo@ejemplo.com">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn-primary">
          <i class="bi bi-envelope-fill" aria-hidden="true"></i>
          <span data-part-texto-enviar>Agregar y enviar invitación</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: editar participante (la acción del formulario la pone participantes.js según el participante) -->
<div class="modal-backdrop" id="modal-part-editar" data-modal>
  <div class="modal-card modal-card-sm" role="dialog" aria-modal="true" aria-labelledby="modal-part-editar-titulo">
    <div class="modal-header">
      <h2 id="modal-part-editar-titulo" class="modal-title">Editar participante</h2>
      <p class="modal-subtitle" data-part-aviso-correo hidden>Al cambiar el correo se le enviará una invitación nueva y tendrá que confirmar de nuevo.</p>
    </div>
    <form action="" method="POST" class="modal-form" id="form-editar-participante" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
      <div class="alert-error" role="alert" data-part-error hidden></div>
      <div class="input-group">
        <label for="editar_nombre">Nombre</label>
        <input type="text" id="editar_nombre" name="nombre" maxlength="100" required autocomplete="off">
      </div>
      <div class="input-group">
        <label for="editar_correo">Correo electrónico</label>
        <input type="email" id="editar_correo" name="correo" maxlength="150" required autocomplete="off">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn-primary">
          <i class="bi bi-check-lg" aria-hidden="true"></i>
          <span data-part-texto-enviar>Guardar cambios</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: eliminar participante (baja lógica) -->
<div class="modal-backdrop" id="modal-part-eliminar" data-modal>
  <div class="modal-card modal-card-sm" role="alertdialog" aria-modal="true" aria-labelledby="modal-part-eliminar-titulo">
    <div class="modal-header">
      <h2 id="modal-part-eliminar-titulo" class="modal-title">Eliminar participante</h2>
      <p class="modal-subtitle">¿Seguro que quieres eliminar a <strong data-part-nombre></strong> del grupo?</p>
    </div>
    <form action="" method="POST" class="modal-form" id="form-eliminar-participante">
      <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
      <div class="info-banner info-banner-danger" role="note">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <p>Dejará de participar en los próximos sorteos. Su historial en intercambios anteriores se conserva.</p>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn-danger">
          <i class="bi bi-trash-fill" aria-hidden="true"></i>
          <span data-part-texto-enviar>Sí, eliminar</span>
        </button>
      </div>
    </form>
  </div>
</div>
>>>>>>> origin/participantes_invitaciones
