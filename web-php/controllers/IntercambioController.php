<?php
// El autoload de index.php no incluye services/plantillas, por eso se carga aquí.
require_once BASE_PATH . '/services/plantillas/PlantillaFactory.php';
// Crear el intercambio de un grupo (con su lista de asistencia e imagen) y reprogramar su fecha.
class IntercambioController extends Controller
{
    private Intercambio $intercambios;
    private Asistencia $asistencia;

    public function __construct()
    {
        $this->intercambios = new Intercambio();
        $this->asistencia   = new Asistencia();
    }

    // POST /grupos/{id}/sorteo  (formulario "Nuevo sorteo")
    public function crear(string $id): void
    {
        $idGrupo   = (int) $id;
        $idUsuario = $this->usuarioDelGrupo($idGrupo);
        $volver    = "/grupos/$idGrupo";

        $fallo = function (string $mensaje) use ($volver): void {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $mensaje];
            $this->redirigir($volver);
        };

        if (!Session::validarCsrf($_POST['csrf_token'] ?? null)) {
            $fallo('Tu sesión expiró. Intenta de nuevo.');
        }

        // --- fecha
        $fecha = FormatoFecha::desdeFormulario((string) ($_POST['fecha_evento'] ?? ''));
        if (!$fecha) {
            $fallo('Elige la fecha y hora del intercambio.');
        }
        if ($fecha <= new DateTimeImmutable('now', FormatoFecha::zona())) {
            $fallo('La fecha del intercambio debe ser futura.');
        }

        // --- regla K
        $k = filter_var($_POST['regla_k'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
        if ($k === false) {
            $fallo('La regla anti-repetición debe ser un número entre 0 y 20.');
        }

        // --- temática
        $tematica = (string) ($_POST['tematica'] ?? 'sin_tema');
        if (!in_array($tematica, PlantillaFactory::TEMATICAS, true)) {
            $fallo('Elige una temática válida.');
        }

        // --- textos opcionales
        $direccion = $this->textoOpcional('direccion_texto', 255);
        $mensaje   = $this->textoOpcional('mensaje_personalizado', 1000);
        $mapa      = $this->textoOpcional('url_ubicacion', 500);
        if ($direccion === false || $mensaje === false || $mapa === false) {
            $fallo('Alguno de los textos es demasiado largo.');
        }
        if ($mapa !== null && !preg_match('#^https?://#i', $mapa)) {
            $fallo('El enlace del mapa debe empezar con http:// o https://');
        }

        // --- asistentes: solo participantes confirmados del grupo
        $asisten = $this->asistencia->confirmadosDelGrupo($idGrupo, (array) ($_POST['participantes'] ?? []));
        if (count($asisten) < 2) {
            $fallo('Selecciona al menos 2 participantes confirmados para el sorteo.');
        }

        if ($this->intercambios->activoDeGrupo($idGrupo)) {
            $fallo('Este grupo ya tiene un sorteo activo.');
        }

        // --- imagen (opcional): primero se sube; si la BD falla se borra
        $ruta    = null;
        $storage = new StorageService();
        $archivo = $_FILES['imagen_tarjeta'] ?? null;
        if ($archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $ruta = $storage->subirImagen($archivo);
            } catch (InvalidArgumentException | RuntimeException $e) {
                $fallo($e->getMessage());
            }
        }

        try {
            $this->intercambios->crear($idGrupo, [
                'fecha_evento'          => $fecha->format('c'),
                'regla_k'               => $k,
                'tematica'              => $tematica === 'sin_tema' ? null : $tematica,
                'mensaje_personalizado' => $mensaje,
                'direccion_texto'       => $direccion,
                'url_ubicacion'         => $mapa,
                'imagen_tarjeta'        => $ruta,
            ], $asisten);
        } catch (Throwable $e) {
            if ($ruta) {
                try { $storage->eliminar($ruta); } catch (Throwable) {}
            }
            if (!$e instanceof DomainException) {
                error_log('IntercambioController::crear: ' . $e->getMessage());
            }
            $fallo($e instanceof DomainException ? $e->getMessage() : 'No se pudo crear el intercambio. Intenta de nuevo.');
        }

        // TODO(sorteo): aquí se conecta el módulo de sorteo. Con el id del intercambio recién creado:
        //   1) generar las asignaciones (AlgoritmoSorteo / SorteoService) y guardarlas en historial;
        //   2) por cada asignación, CorreoService::enviarAsignacion($intercambio, $grupo, $asignacion).

        $_SESSION['flash'] = ['tipo' => 'ok', 'mensaje' => 'Intercambio creado.'];
        $this->redirigir($volver);
    }

    // POST /grupos/{id}/intercambio/reprogramar  (modal "Reprogramar fecha")
    // Responde JSON si la petición viene de fetch (X-Requested-With) y redirige si es un POST normal.
    public function reprogramar(string $id): void
    {
        $idGrupo   = (int) $id;
        $idUsuario = $this->usuarioDelGrupo($idGrupo);
        $esAjax    = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

        $responder = function (bool $ok, string $mensaje, array $extra = []) use ($esAjax, $idGrupo): void {
            if ($esAjax) {
                $this->json(['ok' => $ok, 'mensaje' => $mensaje] + $extra, $ok ? 200 : 422);
                exit;
            }
            $_SESSION['flash'] = ['tipo' => $ok ? 'ok' : 'error', 'mensaje' => $mensaje];
            $this->redirigir("/grupos/$idGrupo");
        };

        if (!Session::validarCsrf($_POST['csrf_token'] ?? null)) {
            $responder(false, 'Tu sesión expiró. Recarga la página.');
        }
        $activo = $this->intercambios->activoDeGrupo($idGrupo);
        if (!$activo) {
            $responder(false, 'Este grupo no tiene un sorteo activo.');
        }
        $fecha = FormatoFecha::desdeFormulario((string) ($_POST['nueva_fecha'] ?? ''));
        if (!$fecha) {
            $responder(false, 'Elige la nueva fecha y hora.');
        }
        if ($fecha <= new DateTimeImmutable('now', FormatoFecha::zona())) {
            $responder(false, 'La nueva fecha debe ser futura.');
        }

        $this->intercambios->reprogramar((int) $activo['id_intercambio'], $fecha->format('c'));
        $responder(true, 'Fecha reprogramada.', [
            'fecha_texto' => FormatoFecha::texto($fecha),
            'hora_texto'  => FormatoFecha::hora($fecha),
        ]);
    }

    // ------------------------------------------------------------------ auxiliares

    // Exige sesión y que el grupo sea del organizador. Devuelve el id del usuario.
    private function usuarioDelGrupo(int $idGrupo): int
    {
        $this->requerirLogin();
        $idUsuario = (int) $_SESSION['id_usuario'];
        if (!$this->intercambios->grupoDelUsuario($idGrupo, $idUsuario)) {
            http_response_code(404);
            echo '404 - Grupo no encontrado';
            exit;
        }
        return $idUsuario;
    }

    // null si viene vacío, false si pasa del máximo, o el texto limpio.
    private function textoOpcional(string $campo, int $max): string|false|null
    {
        $t = trim((string) ($_POST[$campo] ?? ''));
        if ($t === '') {
            return null;
        }
        return mb_strlen($t) > $max ? false : $t;
    }
}
