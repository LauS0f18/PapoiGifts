<?php
// Rutas de intercambios. $router viene de public/index.php.
// (El formulario "Nuevo sorteo" apunta a /grupos/{id}/sorteo; el sorteo en sí se engancha en IntercambioController::crear.)
$router->post('/grupos/{id}/sorteo',                  [IntercambioController::class, 'crear']);
$router->post('/grupos/{id}/intercambio/reprogramar', [IntercambioController::class, 'reprogramar']);
