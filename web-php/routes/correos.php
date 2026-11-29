<?php
// Rutas de correos. $router viene de public/index.php.
$router->post('/grupos/{id}/correo/vista-previa',        [CorreoController::class, 'vistaPrevia']);
$router->post('/grupos/{id}/participantes/{pid}/reenviar', [CorreoController::class, 'reenviar']);
