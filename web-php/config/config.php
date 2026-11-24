<?php
// config/config.php
// Configuración general: carga las variables del .env y ofrece la función env().
// En local lee el archivo .env; en Render las variables vienen del panel (Environment).
// Se incluye una sola vez desde public/index.php, antes de Session::iniciar().

// Carga un archivo .env (formato CLAVE=valor) sin pisar variables ya definidas.
function cargarEnv(string $ruta): void
{
    if (!is_readable($ruta)) {
        return;
    }

    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);

        // Ignora comentarios y líneas sin "="
        if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
            continue;
        }

        [$clave, $valor] = explode('=', $linea, 2);
        $clave = trim($clave);
        $valor = trim($valor);

        // Quita comillas simples o dobles alrededor del valor
        if (strlen($valor) >= 2 && in_array($valor[0], ['"', "'"], true) && $valor[-1] === $valor[0]) {
            $valor = substr($valor, 1, -1);
        }

        if (getenv($clave) === false) {
            putenv("$clave=$valor");
            $_ENV[$clave] = $valor;
        }
    }
}

// Devuelve el valor de una variable de entorno o $defecto si no existe.
function env(string $clave, ?string $defecto = null): ?string
{
    $valor = getenv($clave);
    return $valor === false ? $defecto : $valor;
}

// El .env vive en la raíz del repositorio (junto a .env.example).
// BASE_PATH apunta a web-php/, así que se busca un nivel arriba y, si no, dentro.
cargarEnv(dirname(BASE_PATH) . '/.env');
cargarEnv(BASE_PATH . '/.env');

// Zona horaria de la aplicación (las fechas se guardan en TIMESTAMPTZ).
date_default_timezone_set(env('APP_TIMEZONE', 'America/Mexico_City'));

// Muestra errores solo en desarrollo.
$esProduccion = env('APP_ENV', 'local') === 'production';
ini_set('display_errors', $esProduccion ? '0' : '1');
error_reporting(E_ALL);

// URL pública de la app; se usa para los enlaces de los correos (/confirmar/{token}).
define('APP_URL', rtrim(env('APP_URL', 'http://localhost:8000'), '/'));
