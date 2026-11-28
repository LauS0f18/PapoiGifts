<?php
// routes/participantes.php
// Alta, edición, baja lógica y reenvío de invitaciones de participantes (solo organizador con sesión).
// $router viene de public/index.php.

$router->post('/grupos/{id}/participantes',                                [ParticipanteController::class, 'crear']);
$router->post('/grupos/{id}/participantes/{id_participante}/editar',       [ParticipanteController::class, 'editar']);
$router->post('/grupos/{id}/participantes/{id_participante}/eliminar',     [ParticipanteController::class, 'eliminar']);
$router->post('/grupos/{id}/participantes/{id_participante}/reenviar',     [ParticipanteController::class, 'reenviar']);
