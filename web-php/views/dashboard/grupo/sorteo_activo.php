<?php
// Panel "Sorteo activo". Variables (vienen de grupo.php):
//   $grupo (array), $csrf_token (string), $e (closure),
//   $intercambio (array): fecha_texto ("24 de diciembre de 2026"), hora_texto ("19:00"),
//   $seguimiento (array): id_participante, nombre, correo,
//                         envio ('enviado'|'pendiente'|'fallido')

/** @var array $grupo */
/** @var array $intercambio */
/** @var array $seguimiento */
/** @var string $csrf_token */
/** @var Closure $e */
$seguimiento = $seguimiento ?? [];
?>
<div class="tab-content tab-sorteo-activo">
    <?php if (!empty($flash)): ?>
        <div class="<?= $flash['tipo'] === 'ok' ? 'alert-success' : 'alert-error' ?>" role="status"><?= $e($flash['mensaje']) ?></div>
    <?php endif; ?>
    <div class="spoiler-banner" role="status">
        <span class="spoiler-lock-icon" aria-hidden="true"></span>
        <div class="spoiler-banner-text">
            <h2 class="spoiler-title">La sorpresa está a salvo</h2>
            <p class="spoiler-description">
                Las asignaciones están protegidas por el candado anti-spoiler. Solo se mostrarán una vez transcurrida la fecha del intercambio.
            </p>
        </div>
    </div>

    <div class="active-exchange-header">
        <div class="active-exchange-info">
            <h2 class="active-exchange-title">Todo listo para compartir</h2>
            <p class="active-exchange-date"><?= $e($intercambio['fecha_texto']) ?> · <?= $e($intercambio['hora_texto']) ?></p>
        </div>

        <button type="button" class="btn-primary reschedule-btn" id="btn-reprogramar-fecha">
            <span class="calendar-icon" aria-hidden="true"></span>
            <span>Reprogramar fecha</span>
        </button>
    </div>

    <div class="tracking-section">
        <div class="tracking-header">
            <span class="tracking-label">Seguimiento de envíos</span>
            <span class="tracking-count"><?= count($seguimiento) ?> asistentes</span>
        </div>

        <div class="table-responsive">
            <table class="participants-table tracking-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo electrónico</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($seguimiento as $s): ?>
                        <?php $ok = $s['envio'] === 'enviado'; ?>
                        <tr>
                            <td><?= $e($s['nombre']) ?></td>
                            <td><?= $e($s['correo']) ?></td>
                            <td>
                                <span class="badge badge-sm <?= $ok ? 'badge-activo' : 'badge-no-activo' ?>">
                                    <?= $ok ? 'Enviado' : ($s['envio'] === 'fallido' ? 'Fallido' : 'Pendiente') ?>
                                </span>
                            </td>
                            <td>
                                <form action="/grupos/<?= (int)$grupo['id_grupo'] ?>/participantes/<?= (int)$s['id_participante'] ?>/reenviar" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">
                                    <input type="hidden" name="tab" value="sorteo-activo">
                                    <button type="submit" class="resend-mail-btn">
                                        <i class="bi bi-envelope-arrow-up" aria-hidden="true"></i>
                                        <span>Reenviar correo</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>