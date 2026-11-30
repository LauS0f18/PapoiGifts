<?php
// Carga vistas y responde JSON.
class Controller
{
    // El parámetro se llama $__vista para que ninguna variable de $datos (p. ej. 'nombre')
    // pueda pisarlo con extract() y cambiar el archivo que se carga.
    protected function vista(string $__vista, array $datos = []): void
    {
        extract($datos);
        require BASE_PATH . "/views/$__vista.php";
    }

    protected function json(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    }

    protected function redirigir(string $ruta): void
    {
        header("Location: $ruta");
        exit;
    }

    // Protege rutas del organizador.
    protected function requerirLogin(): void
    {
        if (!Session::estaAutenticado()) {
            $this->redirigir('/login');
        }
    }
}