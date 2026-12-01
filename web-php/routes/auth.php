<?php
// Rutas de autenticación. $router viene de public/index.php.
$router->get('/',                              [AuthController::class, 'inicio']);
$router->get('/login',                         [AuthController::class, 'mostrarLogin']);
$router->post('/login',                        [AuthController::class, 'login']);
$router->get('/registro',                      [AuthController::class, 'mostrarRegistro']);
$router->get('/recuperar-password',            [AuthController::class, 'mostrarRecuperar']);
$router->post('/recuperar-password',           [AuthController::class, 'recuperar']);
$router->get('/restablecer-password/{token}',  [AuthController::class, 'mostrarRestablecer']);
$router->post('/restablecer-password/{token}', [AuthController::class, 'restablecer']);
$router->get('/logout',                        [AuthController::class, 'logout']);
$router->post('/cuenta/credenciales',          [AuthController::class, 'cambiarCredenciales']);
$router->post('/cuenta/eliminar',              [AuthController::class, 'eliminarCuenta']);
$router->get('/verificar/{token}',             [AuthController::class, 'verificar']);