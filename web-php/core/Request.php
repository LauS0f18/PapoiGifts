<?php
// core/Request.php
// Encapsula la petición HTTP (GET, POST, archivos y datos del servidor).
// Los controladores la usan en lugar de leer $_GET y $_POST directamente.
//
// Ejemplo en un controlador:
//   $req    = new Request();
//   $correo = $req->post('correo');
class Request
{
    private array $get;
    private array $post;
    private array $archivos;
    private array $servidor;

    public function __construct()
    {
        $this->get      = $_GET;
        $this->post     = $_POST;
        $this->archivos = $_FILES;
        $this->servidor = $_SERVER;
    }

    // Método HTTP en mayúsculas: "GET" o "POST".
    public function metodo(): string
    {
        return strtoupper($this->servidor['REQUEST_METHOD'] ?? 'GET');
    }

    public function esPost(): bool
    {
        return $this->metodo() === 'POST';
    }

    // Ruta sin la query string: "/grupos/5".
    public function ruta(): string
    {
        $uri = $this->servidor['REQUEST_URI'] ?? '/';
        return parse_url($uri, PHP_URL_PATH) ?: '/';
    }

    // Valor de $_GET (texto sin espacios sobrantes) o $defecto.
    public function get(string $clave, mixed $defecto = null): mixed
    {
        return $this->limpiar($this->get[$clave] ?? $defecto);
    }

    // Valor de $_POST (texto sin espacios sobrantes) o $defecto.
    public function post(string $clave, mixed $defecto = null): mixed
    {
        return $this->limpiar($this->post[$clave] ?? $defecto);
    }

    // Todos los datos de $_POST, ya limpios.
    public function todoPost(): array
    {
        return $this->limpiar($this->post);
    }

    // Archivo subido (arreglo de $_FILES) o null si no se envió uno.
    public function archivo(string $clave): ?array
    {
        $a = $this->archivos[$clave] ?? null;
        if ($a === null || ($a['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $a;
    }

    // IP del cliente (útil para limitar intentos de login).
    public function ip(): string
    {
        return $this->servidor['REMOTE_ADDR'] ?? '';
    }

    // Quita espacios al inicio y al final; funciona con textos y con arreglos.
    private function limpiar(mixed $valor): mixed
    {
        if (is_array($valor)) {
            return array_map(fn($v) => $this->limpiar($v), $valor);
        }
        return is_string($valor) ? trim($valor) : $valor;
    }
}
