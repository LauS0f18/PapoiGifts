<?php
// Confirmación exitosa (invitado, sin sesión).
// Variables que recibe del controlador:
//   $nombre_grupo (string), $fecha_texto (string|null), $hora_texto (string|null)
$titulo  = 'Participación confirmada - PapoiGift';
$estilos = ['/css/publico.css'];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/logo.php';
?>

<main class="publico-wrapper">
    <section class="publico-card">

        <div class="publico-check"><i class="bi bi-check-lg"></i></div>

        <h1 class="publico-saludo">¡Ya eres parte de la sorpresa!</h1>
        <p class="publico-texto">Tu participación ha sido confirmada. Cuando se realice el sorteo, conocerás a quién sorprender.</p>
        <h2 class="publico-grupo"><?= htmlspecialchars($nombre_grupo ?? '') ?></h2>

        <?php if (!empty($fecha_texto)): ?>
            <div class="evento-box">
                <span class="evento-label">Fecha y hora del evento</span>
                <strong><?= htmlspecialchars($fecha_texto) ?></strong>
                <?php if (!empty($hora_texto)): ?>
                    <strong><?= htmlspecialchars($hora_texto) ?></strong>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="btn-primary btn-block btn-hecho" role="status"><i class="bi bi-check-lg"></i> Participación confirmada</div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
