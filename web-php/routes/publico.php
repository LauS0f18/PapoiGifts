<?php
// routes/publico.php
// Páginas públicas, sin login. $router viene de public/index.php.

// Confirmación de participación por token (el enlace llega por correo).
$router->get('/confirmar/{token}',  [PublicoController::class, 'confirmar']);
$router->post('/confirmar/{token}', [PublicoController::class, 'procesarConfirmacion']);
