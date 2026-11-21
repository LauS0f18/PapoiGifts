<?php
// Confirmación de participante (invitado, sin sesión). Se abre desde el enlace del correo.
// Variables que recibe del controlador:
//   $nombre_participante (string), $nombre_grupo (string),
//   $fecha_texto (string|null) p. ej. "Sábado, 21 de noviembre de 2026",
//   $hora_texto (string|null) p. ej. "19:00 h",
//   $token (string), $csrf_token (string), $error (string|null)
$titulo  = 'Confirmar participación - PapoiGift';
$estilos = ['/css/publico.css'];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/logo.php';
?>

<main class="publico-wrapper">
    <section class="publico-card">

        <h1 class="publico-saludo">¡Hola, <?= htmlspecialchars($nombre_participante ?? '') ?>!</h1>
        <p class="publico-texto">Has sido invitada al grupo</p>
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

        <?php if (!empty($error)): ?>
            <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="/confirmar/<?= htmlspecialchars($token ?? '') ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <button type="submit" class="btn-primary btn-block">Confirmar participación</button>
        </form>

        <p class="publico-nota">No necesitas iniciar sesión para confirmar</p>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
