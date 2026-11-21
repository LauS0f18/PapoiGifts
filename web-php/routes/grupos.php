<?php
// Rutas de grupos
$router->get('/grupos', [GrupoController::class, 'index']);
$router->get('/grupos/{id}', [GrupoController::class, 'ver']);
$router->post('/grupos', [GrupoController::class, 'crear']);