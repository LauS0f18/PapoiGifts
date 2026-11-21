<?php
// Relaciona cada URL con su controlador y método.
class Router
{
    private array $rutas = [];

    public function get(string $ruta, array $accion): void  { $this->agregar('GET', $ruta, $accion); }
    public function post(string $ruta, array $accion): void { $this->agregar('POST', $ruta, $accion); }

    private function agregar(string $metodo, string $ruta, array $accion): void
    {
        // "/confirmar/{token}" -> regex con grupos nombrados
        $patron = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($ruta, '/') ?: '/');
        $this->rutas[$metodo][] = ['patron' => '#^' . $patron . '$#', 'accion' => $accion];
    }

    public function despachar(string $metodo, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';

        foreach ($this->rutas[$metodo] ?? [] as $ruta) {
            if (preg_match($ruta['patron'], $path, $coincidencias)) {
                [$clase, $metodoControlador] = $ruta['accion'];
                $params = array_filter($coincidencias, 'is_string', ARRAY_FILTER_USE_KEY);
                (new $clase())->$metodoControlador(...array_values($params));
                return;
            }
        }

        // Si la ruta existe pero con otro método -> 405; si no -> 404.
        foreach ($this->rutas as $m => $lista) {
            foreach ($lista as $ruta) {
                if ($m !== $metodo && preg_match($ruta['patron'], $path)) {
                    http_response_code(405);
                    echo '405 - Método no permitido';
                    return;
                }
            }
        }
        http_response_code(404);
        echo '404 - Página no encontrada';
    }
}