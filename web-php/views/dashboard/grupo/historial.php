<?php
// Panel "Historial": ediciones anteriores del grupo y sus asignaciones.
// Variables (vienen de grupo.php):
//   $ediciones (array), una por intercambio, de la más reciente a la más antigua:
//       id_intercambio (int), tematica (string|null),
//       fecha_texto (string) p. ej. "24 de diciembre de 2026",
//       regla_k (int), num_participantes (int),
//       bloqueada (bool)  true si es la edición actual y aún no pasa la fecha,
//       asignaciones (array de ['emisor' => string, 'receptor' => string]);
//                    vacío si bloqueada es true (no se envían al navegador).
//   $e (closure) para escapar texto
/** @var array $ediciones */
/** @var Closure $e */
$ediciones = $ediciones ?? [];
?>
<div class="tab-content tab-historial">
    <div class="historial-header">
        <h2 class="historial-title">Recuerdos que se comparten</h2>
        <p class="historial-subtitle">Cada edición tiene su propia historia</p>
    </div>

    <?php if (empty($ediciones)): ?>

        <div class="historial-empty">
            <span class="historial-empty-icon" aria-hidden="true"><i class="bi bi-clock-history"></i></span>
            <h3 class="historial-empty-title">El primer recuerdo está por llegar</h3>
            <p class="historial-empty-text">Aún no hay recuerdos anteriores en este grupo</p>
        </div>

    <?php else: ?>

        <div class="historial-list">
            <?php foreach ($ediciones as $i => $ed): ?>
                <?php
                $titulo_ed = trim(($ed['tematica'] ?: 'Sin temática') . ' · ' . $ed['fecha_texto']);
                ?>

                <?php if (!empty($ed['bloqueada'])): ?>
                    <!-- Edición actual: asignaciones ocultas hasta que pase la fecha -->
                    <article class="historial-card is-locked">
                        <div class="historial-card-top">
                            <div class="historial-card-info">
                                <h3 class="historial-edition-title"><?= $e($titulo_ed) ?></h3>
                                <p class="historial-edition-meta">K = <?= (int)$ed['regla_k'] ?> · Edición actual</p>
                            </div>
                            <span class="historial-lock-icon" aria-hidden="true"><i class="bi bi-lock-fill"></i></span>
                        </div>

                        <div class="historial-locked-banner" role="status">
                            <span class="historial-warning-dot" aria-hidden="true"><i class="bi bi-exclamation-circle"></i></span>
                            <p>Asignaciones bloqueadas hasta que transcurra la fecha del intercambio.</p>
                        </div>
                    </article>

                <?php else: ?>
                    <!-- Edición anterior: se abre y cierra con <details>, sin JS -->
                    <details class="historial-card is-expanded"<?= $i === 0 ? ' open' : '' ?>>
                        <summary class="historial-card-top">
                            <div class="historial-card-info">
                                <h3 class="historial-edition-title"><?= $e($titulo_ed) ?></h3>
                                <p class="historial-edition-meta"><?= (int)$ed['num_participantes'] ?> Participantes · K = <?= (int)$ed['regla_k'] ?></p>
                            </div>
                            <span class="historial-chevron" aria-hidden="true"><i class="bi bi-chevron-down"></i></span>
                        </summary>

                        <div class="table-responsive">
                            <table class="historial-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Emisor</th>
                                        <th scope="col">Receptor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ed['asignaciones'] as $a): ?>
                                        <tr>
                                            <td><?= $e($a['emisor']) ?></td>
                                            <td><?= $e($a['receptor']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endif; ?>

            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>