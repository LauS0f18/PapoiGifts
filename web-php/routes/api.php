<?php
// Rutas de los servicios JSON
$router->post('/api/grupos/{id}/validar-k', [ApiController::class, 'validarK']);
$router->post('/api/grupos/{id}/sortear',   [ApiController::class, 'sortear']);