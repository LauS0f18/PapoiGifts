<?php
// Barra superior. Sin sesión muestra solo la marca; con sesión agrega
// el enlace "Mis grupos" y el menú del usuario.
// Variable opcional: $paginaActiva (string, p. ej. 'grupos').
$haySesion     = isset($_SESSION['id_usuario']);
$nombreUsuario = $_SESSION['nombre'] ?? 'Mi cuenta';
$paginaActiva  = $paginaActiva ?? '';
?>
<header class="main-header">
    <a href="/grupos" class="brand-logo">
        <img src="/img/logo_horizontal.png" alt="PapoiGift">
    </a>

    <?php if ($haySesion): ?>
        <nav class="main-nav">
            <details class="user-menu">
                <summary>
                    <span class="user-avatar"><i class="bi bi-person-fill"></i></span>
                    <span class="user-name"><?= htmlspecialchars($nombreUsuario) ?></span>
                    <i class="bi bi-chevron-down"></i>
                </summary>
                <div class="user-menu-list">
                    <a href="/logout">Cerrar sesión</a>
                </div>
            </details>
        </nav>
    <?php endif; ?>
</header>