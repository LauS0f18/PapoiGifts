<?php
// Panel "Nuevo sorteo". Variables (vienen de grupo.php):
//   $grupo, $participantes (estado 'confirmado'|'pendiente'), $csrf_token, $e
// Solo los participantes confirmados entran al sorteo.
$confirmados = count(array_filter($participantes ?? [], fn($p) => $p['estado'] === 'confirmado'));
$total       = count($participantes ?? []);
$sorteos_previos = $sorteos_previos ?? 0;
$k_max = SorteoService::kMaximo((int)$sorteos_previos, $confirmados);
?>


<form action="/grupos/<?= (int)$grupo['id_grupo'] ?>/sorteo" method="POST" enctype="multipart/form-data" class="sorteo-layout">
    <input type="hidden" name="csrf_token" value="<?= $e($csrf_token) ?>">

    <!-- Columna izquierda: participantes, regla K y acciones -->
    <div class="sorteo-col-left">
        <div class="sorteo-section-header">
            <h2 class="sorteo-title">¿Quiénes se suman?</h2>
            <p class="sorteo-subtitle"><?= $total ?>/50 participantes · <?= $confirmados ?> confirmados</p>
        </div>

        <div class="participants-checklist" role="group" aria-label="Seleccionar participantes">
            <label class="checklist-row checklist-header">
                <input type="checkbox" id="seleccionar-todos" checked>
                <span>Seleccionar todos</span>
            </label>

            <?php foreach ($participantes as $p): ?>
                <?php $conf = $p['estado'] === 'confirmado'; ?>
                <div class="checklist-row">
                    <input type="checkbox" name="participantes[]" value="<?= (int)$p['id_participante'] ?>"
                        <?= $conf ? 'checked' : 'disabled' ?>>
                    <span><?= $e($p['nombre']) ?></span>
                    <?php if (!$conf): ?><span class="badge badge-sm badge-no-activo">Pendiente</span><?php endif; ?>
                </div>
            <?php endforeach; ?>

        </div>
        <div class="rule-block">
            <label for="regla_k" class="field-label">Regla anti-repetición</label>
            <input
                type="number"
                id="regla_k"
                name="regla_k"
                class="rule-number-input"
                value="0"
                min="0"
                max="<?= (int)$k_max ?>"
                data-sorteos-previos="<?= (int)$sorteos_previos ?>"
                <?= $k_max === 0 ? 'readonly' : '' ?>>
                        <p class="rule-hint" id="regla-k-ayuda">
                <?php if ($k_max === 0): ?>
                    Aún no hay sorteos anteriores en este grupo, así que la regla es 0 (sin restricción).
                <?php else: ?>
                    Veces que un destinatario puede repetirse en todo el historial (1 = nunca se repite). Máximo: <?= (int)$k_max ?>.
                <?php endif; ?>
            </p>
        </div>

        <div class="sorteo-actions">
            <button type="submit" class="btn-primary sorteo-btn">
                <i class="bi bi-send-fill"></i> Realizar sorteo y enviar correos
            </button>
            <button type="button" class="btn-secondary sorteo-btn" id="btn-vista-previa-correo">
                <i class="bi bi-eye-fill"></i> Vista previa del correo
            </button>
        </div>
    </div>

    <!-- Columna derecha -->
    <div class="sorteo-col-right">
        <div class="sorteo-section-header">
            <h2 class="sorteo-title">Dale forma a la sorpresa</h2>
        </div>

        <div class="field-group">
            <label for="fecha_evento" class="field-label">Fecha y hora del intercambio</label>
            <input
                type="datetime-local"
                id="fecha_evento"
                name="fecha_evento"
                class="field-control"
                value="2026-12-14T17:00"
                min="<?= (new DateTimeImmutable('now', FormatoFecha::zona()))->format('Y-m-d') ?>T00:00">
        </div>

        <div class="field-group">
            <span class="field-label">Temática</span>
            <div class="themes-grid" role="radiogroup" aria-label="Temática del intercambio">
                <label class="theme-card">
                    <input type="radio" name="tematica" value="14_febrero">
                    <span class="theme-icon" aria-hidden="true"><i class="bi bi-heart-fill"></i></span>
                    <span class="theme-name">14 de febrero</span>
                </label>

                <label class="theme-card is-selected">
                    <input type="radio" name="tematica" value="navideno" checked>
                    <span class="theme-icon" aria-hidden="true"><i class="bi bi-tree-fill"></i></span>
                    <span class="theme-name">Navideño</span>
                </label>

                <label class="theme-card">
                    <input type="radio" name="tematica" value="halloween">
                    <span class="theme-icon" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
                    <span class="theme-name">Halloween</span>
                </label>

                <label class="theme-card">
                    <input type="radio" name="tematica" value="ano_nuevo">
                    <span class="theme-icon" aria-hidden="true"><i class="bi bi-stars"></i></span>
                    <span class="theme-name">Año nuevo</span>
                </label>

                <label class="theme-card">
                    <input type="radio" name="tematica" value="sin_tema">
                    <span class="theme-icon" aria-hidden="true"><i class="bi bi-emoji-smile-fill"></i></span>
                    <span class="theme-name">Sin temática</span>
                </label>
            </div>
        </div>

        <div class="field-group">
            <label for="direccion_texto" class="field-label">
                Dirección física <span class="optional-tag">(Opcional)</span>
            </label>
            <input
                type="text"
                id="direccion_texto"
                name="direccion_texto"
                class="field-control"
                placeholder="¿Dónde nos reunimos?">
        </div>

        <div class="field-group">
            <label for="url_ubicacion" class="field-label">
                Enlace del mapa <span class="optional-tag">(Opcional)</span>
            </label>
            <input
                type="url"
                id="url_ubicacion"
                name="url_ubicacion"
                class="field-control"
                placeholder="https://maps.app.goo.gl/mfsW8ckDvG7jbFcB8">
        </div>

        <div class="field-group">
            <label for="mensaje_personalizado" class="field-label">
                Mensaje personalizado <span class="optional-tag">(Opcional)</span>
            </label>
            <textarea
                id="mensaje_personalizado"
                name="mensaje_personalizado"
                class="field-control field-textarea"
                rows="2">¡Nos vemos para celebrar juntos!</textarea>
        </div>

        <div class="field-group">
            <label for="imagen_tarjeta" class="field-label">
                Imagen para el correo <span class="optional-tag">(Opcional)</span>
            </label>
            <label class="upload-dropzone" for="imagen_tarjeta">
                <input
                    type="file"
                    id="imagen_tarjeta"
                    name="imagen_tarjeta"
                    accept="image/jpeg,image/png,image/webp"
                    hidden>
                <span class="upload-icon" aria-hidden="true"><i class="bi bi-upload"></i></span>
                <span class="upload-main-text">Arrastra una imagen o selecciónala</span>
                <span class="upload-sub-text">JPG, PNG o WebP · Hasta 5 MB</span>
            </label>
        </div>
    </div>
</form>