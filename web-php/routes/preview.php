<?php
$router->get('/preview/grupo',         [PreviewController::class, 'grupo']);
$router->get('/preview/grupo-activo',  [PreviewController::class, 'grupoActivo']);
$router->get('/preview/confirmar',     [PreviewController::class, 'confirmar']);
$router->get('/preview/confirmado',    [PreviewController::class, 'confirmado']);