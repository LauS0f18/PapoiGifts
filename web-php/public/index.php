<?php
// Front Controller: punto de entrada de la aplicación.

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/config.php';

// Autoload simple (sin Composer): busca la clase por nombre de archivo en estas carpetas.
spl_autoload_register(function (string $clase): void {
    foreach (['core', 'controllers', 'models', 'services', 'config'] as $carpeta) {
        $archivo = BASE_PATH . "/$carpeta/$clase.php";
        if (is_file($archivo)) {
            require $archivo;
            return;
        }
    }
});

Session::iniciar();

$router = new Router();

// Cada archivo de rutas recibe $router y registra sus rutas.
foreach (['auth', 'grupos', 'api', 'correos','preview' /*'participantes', 'intercambios', 'publico', 'api'*/] as $modulo) {
    require BASE_PATH . "/routes/$modulo.php";
}

$router->despachar($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);