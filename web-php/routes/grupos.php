<?php
// Rutas de grupos
$router->get('/grupos', [GrupoController::class, 'index']);
$router->get('/grupos/{id}', [GrupoController::class, 'ver']);
$router->post('/grupos', [GrupoController::class, 'crear']);
$router->post('/grupos/{id}/editar', [GrupoController::class, 'editar']);
$router->post('/grupos/{id}/eliminar', [GrupoController::class, 'eliminar']);