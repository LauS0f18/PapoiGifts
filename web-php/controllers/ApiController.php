<?php
// Servicios JSON para el sorteo. Las asignaciones nunca se devuelven al navegador.
class ApiController extends Controller
{
    // POST /api/grupos/{id}/validar-k
    // Recibe participantes[] y regla_k. Responde si el sorteo es posible y, si no, por qué.
    public function validarK(string $id): void
    {
        $req = $this->entrada();
        $this->grupoDelUsuario((int)$id);

        $k = $this->leerK($req);
        if ($k === null) {
            $this->json(['ok' => false, 'error' => 'La regla K debe ser un número entero, 0 o mayor.'], 422);
            return;
        }

        $r = (new SorteoService())->validar((int)$id, $this->leerIds($req), $k);
        $this->json(['ok' => true] + $r);
    }

    // POST /api/grupos/{id}/sortear
    // Recibe participantes[], regla_k, fecha_evento, tematica y los datos opcionales del evento.
    public function sortear(string $id): void
    {
        $req = $this->entrada();
        $this->grupoDelUsuario((int)$id);

        $post = $req->todoPost();
        $post['regla_k'] = $post['regla_k'] ?? '0';

        $v = new Validator($post);
        $v->requerido('fecha_evento', 'Elige la fecha y hora del intercambio.')
            ->fechaFutura('fecha_evento', 'La fecha debe ser posterior a ahora.')
            ->entero('regla_k', 0, null, 'La regla K debe ser un número entero, 0 o mayor.')
            ->url('url_ubicacion', 'El enlace del mapa no es válido.')
            ->longitudMax('direccion_texto', 255, 'La dirección es demasiado larga.')
            ->longitudMax('mensaje_personalizado', 1000, 'El mensaje es demasiado largo.');
        $errores = $v->errores();

        $tematica = (string)($post['tematica'] ?? 'sin_tema');
        if (!array_key_exists($tematica, SorteoService::TEMATICAS)) {
            $errores['tematica'] = 'Elige una temática válida.';
        }

        $fecha = DateTime::createFromFormat(
            'Y-m-d\TH:i',
            (string)($post['fecha_evento'] ?? ''),
            new DateTimeZone(date_default_timezone_get())
        );
        if (!$fecha && !isset($errores['fecha_evento'])) {
            $errores['fecha_evento'] = 'La fecha no es válida.';
        }

        if ($errores) {
            $this->json(['ok' => false, 'errores' => $errores, 'error' => reset($errores)], 422);
            return;
        }

        $rutaImagen = null;
        $storage    = new StorageService();
        $archivo    = $_FILES['imagen_tarjeta'] ?? null;
        if ($archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $rutaImagen = $storage->subirImagen($archivo);
            } catch (InvalidArgumentException | RuntimeException $e) {
                $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
                return;
            }
        }

        $resultado = (new SorteoService())->realizar(
            (int)$id,
            (int)$_SESSION['id_usuario'],
            $this->leerIds($req),
            (int)$post['regla_k'],
            [
                'fecha_evento' => $fecha->format('Y-m-d H:i:sP'),
                'tematica' => SorteoService::TEMATICAS[$tematica],
                'mensaje_personalizado' => $this->opcional($post['mensaje_personalizado'] ?? ''),
                'direccion_texto' => $this->opcional($post['direccion_texto'] ?? ''),
                'url_ubicacion' => $this->opcional($post['url_ubicacion'] ?? ''),
                'imagen_tarjeta' => $rutaImagen,   // TODO: StorageService (Montserrat)
            ]
        );

        if (!$resultado['ok']) {
            if ($rutaImagen) {
                try {
                    $storage->eliminar($rutaImagen);
                } catch (Throwable) {
                }
            }
            $estado = in_array($resultado['codigo'], ['bloqueado'], true) ? 409 : 422;
            $this->json(['ok' => false, 'codigo' => $resultado['codigo'], 'error' => $resultado['error']], $estado);
            return;
        }

        // Correo de cada asignacion. Las asignaciones solo se usan aqui, nunca van al navegador.
        set_time_limit(120);
        $intercambios = new Intercambio();
        $intercambio  = $intercambios->activoDeGrupo((int)$id);
        $grupo        = (new Grupo())->buscar((int)$id, (int)$_SESSION['id_usuario']);
        $correos      = new CorreoService();
        $fallidos     = 0;

        foreach ($resultado['envios'] as $envio) {
            $asig = $intercambios->asignacion((int)$intercambio['id_intercambio'], (int)$envio['id_emisor']);
            try {
                if (!$asig || !$correos->enviarAsignacion($intercambio, $grupo, $asig)) {
                    $fallidos++;
                }
            } catch (Throwable $e) {
                error_log('Sorteo: error al enviar correo: ' . $e->getMessage());
                $fallidos++;
            }
        }

        $this->json(['ok' => true, 'redirect' => '/grupos/' . (int)$id, 'correos_fallidos' => $fallidos]);
    }

    // Exige sesión y token CSRF (cabecera X-CSRF-Token o campo csrf_token). Corta con JSON si falla.
    private function entrada(): Request
    {
        if (!Session::estaAutenticado()) {
            $this->json(['ok' => false, 'error' => 'Inicia sesión para continuar.'], 401);
            exit;
        }

        $req   = new Request();
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $req->post('csrf_token');
        if (!Session::validarCsrf(is_string($token) ? $token : null)) {
            $this->json(['ok' => false, 'error' => 'Sesión expirada. Recarga la página.'], 419);
            exit;
        }
        return $req;
    }

    // 404 si el grupo no existe o no es del usuario.
    private function grupoDelUsuario(int $idGrupo): void
    {
        if ((new Grupo())->buscar($idGrupo, (int)$_SESSION['id_usuario']) === null) {
            $this->json(['ok' => false, 'error' => 'Grupo no encontrado.'], 404);
            exit;
        }
    }

    private function leerIds(Request $req): array
    {
        $ids = $req->post('participantes', []);
        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    private function leerK(Request $req): ?int
    {
        $k = $req->post('regla_k', '0');
        $k = ($k === '' || $k === null) ? '0' : $k;
        $n = filter_var($k, FILTER_VALIDATE_INT);
        return ($n === false || $n < 0) ? null : $n;   // el máximo real lo decide SorteoService
    }

    private function opcional(mixed $valor): ?string
    {
        $valor = trim((string)$valor);
        return $valor === '' ? null : $valor;
    }
}
