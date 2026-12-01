<?php
// El autoload de index.php no incluye services/plantillas, por eso se carga aquí.
require_once BASE_PATH . '/services/plantillas/PlantillaFactory.php';
// Vista previa del correo y reenvío de correos a un participante.
class CorreoController extends Controller
{
    private Intercambio $intercambios;

    public function __construct()
    {
        $this->intercambios = new Intercambio();
    }

    // POST /grupos/{id}/correo/vista-previa  -> JSON {asunto, html}
    public function vistaPrevia(string $id): void
    {
        $idGrupo = (int) $id;
        if (!Session::estaAutenticado()) {
            $this->json(['ok' => false, 'mensaje' => 'Inicia sesión.'], 401);
            return;
        }
        if (!$this->intercambios->grupoDelUsuario($idGrupo, (int) $_SESSION['id_usuario'])) {
            $this->json(['ok' => false, 'mensaje' => 'Grupo no encontrado.'], 404);
            return;
        }
        if (!Session::validarCsrf($_POST['csrf_token'] ?? null)) {
            $this->json(['ok' => false, 'mensaje' => 'Tu sesión expiró. Recarga la página.'], 419);
            return;
        }

        $tematica = (string) ($_POST['tematica'] ?? 'sin_tema');
        $fecha    = FormatoFecha::desdeFormulario((string) ($_POST['fecha_evento'] ?? ''));
        $limpio   = fn(string $c, int $max) => mb_substr(trim((string) ($_POST[$c] ?? '')), 0, $max);

        $datos = [
            'nombre_grupo'    => $this->nombreGrupo($idGrupo),
            'tematica'        => in_array($tematica, PlantillaFactory::TEMATICAS, true) ? $tematica : null,
            'fecha_texto'     => $fecha ? FormatoFecha::textoConDia($fecha) : null,
            'hora_texto'      => $fecha ? FormatoFecha::hora($fecha) . ' h' : null,
            'direccion_texto' => $limpio('direccion_texto', 255),
            'url_ubicacion'   => $limpio('url_ubicacion', 500),
            'mensaje'         => $limpio('mensaje_personalizado', 1000),
            // La imagen no se sube en la vista previa: el JS pone la imagen elegida en este marcador.
            'imagen_url'      => !empty($_POST['tiene_imagen']) ? '#preview-imagen' : '',
        ];

        $this->json(['ok' => true] + (new CorreoService())->vistaPrevia($datos));
    }

    // POST /grupos/{id}/participantes/{pid}/reenviar
    // Con sorteo activo y asignación -> reenvía el resultado; si no, reenvía la invitación de confirmación.
    public function reenviar(string $id, string $pid): void
    {
        $this->requerirLogin();
        $idGrupo = (int) $id;
        $idPart  = (int) $pid;
        $idUser  = (int) $_SESSION['id_usuario'];
        $volver  = "/grupos/$idGrupo" . (($_POST['tab'] ?? '') === 'sorteo-activo' ? '#panel-sorteo-activo' : '');

        if (!$this->intercambios->grupoDelUsuario($idGrupo, $idUser)) {
            http_response_code(404);
            echo '404 - Grupo no encontrado';
            return;
        }
        if (!Session::validarCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_participantes'] = ['tipo' => 'error', 'mensaje' => 'Tu sesión expiró. Intenta de nuevo.'];
            $this->redirigir($volver);
        }

        $correos = new CorreoService();
        $activo  = $this->intercambios->activoDeGrupo($idGrupo);
        $asig    = $activo ? $this->intercambios->asignacion((int) $activo['id_intercambio'], $idPart) : null;

        try {
            $ok = $asig
                ? $correos->enviarAsignacion($activo, ['nombre_grupo' => $this->nombreGrupo($idGrupo)], $asig)
                : $correos->enviarInvitacion($idGrupo, $idPart, $idUser);
        } catch (Throwable $e) {
            error_log('CorreoController::reenviar: ' . $e->getMessage());
            $ok = false;
        }

        $_SESSION['flash_participantes'] = match ($ok) {
            true    => ['tipo' => 'ok',    'mensaje' => 'Correo reenviado.'],
            null    => ['tipo' => 'error', 'mensaje' => 'Participante no encontrado.'],
            default => ['tipo' => 'error', 'mensaje' => 'No se pudo enviar el correo. Intenta de nuevo.'],
        };
        $this->redirigir($volver);
    }

    private function nombreGrupo(int $idGrupo): string
    {
        $st = Conexion::obtener()->prepare('SELECT nombre_grupo FROM grupos WHERE id_grupo = :g');
        $st->execute(['g' => $idGrupo]);
        return (string) ($st->fetchColumn() ?: '');
    }
}
