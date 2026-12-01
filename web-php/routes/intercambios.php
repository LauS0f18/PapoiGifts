<?php
// Rutas de intercambios. $router viene de public/index.php.
$router->post('/grupos/{id}/intercambio/reprogramar', [IntercambioController::class, 'reprogramar']);
