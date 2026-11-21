<?php
// Carga vistas y responde JSON.
class Controller
{
    protected function vista(string $nombre, array $datos = []): void
    {
        extract($datos);
        require BASE_PATH . "/views/$nombre.php";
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