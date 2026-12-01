<?php
// Dashboard: Mis grupos.
// Variables que recibe del controlador:
//   $nombre_usuario (string)  Nombre de pila del organizador (para el saludo).
//   $grupos (array)           Un elemento por grupo, con estas llaves:
//       id_grupo (int), nombre_grupo (string), tematica (string|null),
//       fecha_texto (string|null)  Fecha del intercambio ya formateada ("24 de diciembre de 2026"),
//       estado ('en_curso'|'sin_sorteo'), num_participantes (int)
$titulo       = 'Mis grupos - PapoiGift';
$paginaActiva = 'grupos';
$estilos      = ['/css/dashboard.css'];
$scripts = ['/js/dashboard/grupos.js', '/js/dashboard/modal_grupo.js', '/js/comun/tabs.js'];

$grupos        = $grupos ?? [];
$nombre_usuario = $nombre_usuario ?? '';
$totalGrupos   = count($grupos);
$enCurso       = count(array_filter($grupos, fn($g) => $g['estado'] === 'en_curso'));
$sinSorteo     = $totalGrupos - $enCurso;
$personas      = array_sum(array_column($grupos, 'num_participantes'));
$e = fn($v) => htmlspecialchars((string) $v);

require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>

<main class="dashboard">

    <!-- Banner de bienvenida -->
    <section class="hero">
        <img class="hero-img" src="/img/banner-dashboard.jpeg" alt="">
        <div class="hero-panel">
            <h1>Qué gusto verte, <?= $e($nombre_usuario) ?></h1>
            <p>Reúne a tus personas favoritas y deja que la sorpresa haga el resto.</p>
        </div>
    </section>

    <!-- Resumen -->
    <section class="stats" aria-label="Resumen">
        <div class="stat">
            <span class="stat-icon"><i class="bi bi-people"></i></span>
            <span class="stat-text">
                <span class="stat-num"><?= $totalGrupos ?></span>
                <span class="stat-label"><?= $totalGrupos === 1 ? 'Grupo creado' : 'Grupos creados' ?></span>
            </span>
        </div>
        <div class="stat">
            <span class="stat-icon"><i class="bi bi-gift"></i></span>
            <span class="stat-text">
                <span class="stat-num"><?= $enCurso ?></span>
                <span class="stat-label"><?= $enCurso === 1 ? 'intercambio en curso' : 'intercambios en curso' ?></span>
            </span>
        </div>
        <div class="stat">
            <span class="stat-icon"><i class="bi bi-heart"></i></span>
            <span class="stat-text">
                <span class="stat-num"><?= $personas ?></span>
                <span class="stat-label"><?= $personas === 1 ? 'persona compartiendo' : 'personas compartiendo' ?></span>
            </span>
        </div>
    </section>

    <!-- Encabezado de la lista -->
    <div class="section-head">
        <h2>Mis grupos</h2>
        <button type="button" class="btn-primary" id="btn-crear-grupo">
            <i class="bi bi-plus-lg"></i> Crear nuevo grupo
        </button>
    </div>

    <!-- Pestañas: solo cambian las tarjetas que se muestran (filtra grupos.js) -->
    <div class="tabs" role="tablist">
        <button type="button" class="tab active" data-filtro="todos" role="tab" aria-selected="true">
            Todos <span class="tab-count"><?= $totalGrupos ?></span>
        </button>
        <button type="button" class="tab" data-filtro="en_curso" role="tab" aria-selected="false">
            En curso <span class="tab-count"><?= $enCurso ?></span>
        </button>
        <button type="button" class="tab" data-filtro="sin_sorteo" role="tab" aria-selected="false">
            Sin sorteo <span class="tab-count"><?= $sinSorteo ?></span>
        </button>
    </div>

    <!-- Tarjetas de grupos -->
    <div class="grupos-grid" id="grupos-grid">
        <?php foreach ($grupos as $g): ?>
            <?php $activo = $g['estado'] === 'en_curso'; ?>
            <article class="group-card" data-estado="<?= $e($g['estado']) ?>">
                <div class="group-card-media">
                    <?php if (!empty($g['tematica'])): ?>
                        <span class="group-card-tema"><?= $e($g['tematica']) ?></span>
                    <?php endif; ?>
                    <i class="bi bi-gift"></i>
                </div>

                <div class="group-card-body">
                    <div class="group-card-meta">
                        <span class="badge <?= $activo ? 'badge-activo' : 'badge-no-activo' ?>">
                            <?= $activo ? 'Activo' : 'No activo' ?>
                        </span>
                        <span class="group-card-count">
                            <i class="bi bi-people"></i> <?= (int) $g['num_participantes'] ?>/50
                        </span>
                    </div>

                    <h3 class="group-card-title"><?= $e($g['nombre_grupo']) ?></h3>
                    <p class="group-card-date">
                        <?= !empty($g['fecha_texto']) ? 'Intercambio · ' . $e($g['fecha_texto']) : 'Sin intercambio programado' ?>
                    </p>

                    <a class="group-card-link" href="/grupos/<?= (int) $g['id_grupo'] ?>">
                        Administrar grupo <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <p class="grupos-vacio" id="grupos-vacio" <?= $totalGrupos > 0 ? 'hidden' : '' ?>>
        No hay grupos en esta categoría.
    </p>

</main>

<?php require __DIR__ . '/modal_crear_grupo.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>