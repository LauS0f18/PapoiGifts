<?php
// Panel "Participantes": buscador, botón de agregar y tabla.
// Variables (vienen de grupo.php):
//   $participantes (array): id_participante, nombre, correo, estado ('confirmado'|'pendiente')
//   $e (closure) para escapar texto
?>
<div class="group-toolbar">
  <label class="search-box" for="buscar-participante">
    <input id="buscar-participante" type="search" placeholder="Buscar participante" aria-label="Buscar participante">
    <i class="bi bi-search search-icon" aria-hidden="true"></i>
  </label>

  <button type="button" class="btn-primary" id="btn-agregar-participante">
    <i class="bi bi-plus-lg" aria-hidden="true"></i>
    <span>Agregar participante</span>
  </button>
</div>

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