<?php
// Reprogramar la fecha del sorteo activo de un grupo.
class IntercambioController extends Controller
{
    private Intercambio $intercambios;

    public function __construct()
    {
        $this->intercambios = new Intercambio();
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

        // Se vuelve a leer: $activo es anterior al cambio y no trae la fecha nueva ni reprogramado.
        $activo = $this->intercambios->activoDeGrupo($idGrupo);
        $grupo  = (new Grupo())->buscar($idGrupo, $idUsuario);

        // Reenvío automático a todos los participantes del sorteo.
        set_time_limit(120);
        $correos  = new CorreoService();
        $enviados = 0;
        $fallidos = 0;
        foreach ($this->intercambios->seguimientoEnvios((int) $activo['id_intercambio']) as $fila) {
            $asig = $this->intercambios->asignacion((int) $activo['id_intercambio'], (int) $fila['id_participante']);
            try {
                if ($asig && $correos->enviarAsignacion($activo, $grupo, $asig)) {
                    $enviados++;
                } else {
                    $fallidos++;
                }
            } catch (Throwable $e) {
                error_log('Reprogramar: error al enviar correo: ' . $e->getMessage());
                $fallidos++;
            }
        }

        $mensaje = $fallidos === 0
            ? "Fecha reprogramada. Se reenviaron $enviados correos."
            : "Fecha reprogramada. $enviados correos enviados y $fallidos fallaron; reenvíalos desde el seguimiento.";
        $responder(true, $mensaje, [
            'fecha_texto'      => FormatoFecha::texto($fecha),
            'hora_texto'       => FormatoFecha::hora($fecha),
            'correos_fallidos' => $fallidos,
        ]);
    }


    // Pasa a 'finalizado' los sorteos activos cuyo día ya terminó (zona horaria de la app).
    public function finalizarVencidos(): void
    {
        $st = $this->db->prepare(
            "UPDATE intercambios SET estado = 'finalizado'
             WHERE estado = 'activo'
               AND (fecha_evento AT TIME ZONE :tz1)::date < (NOW() AT TIME ZONE :tz2)::date"
        );
        $zona = date_default_timezone_get();
        $st->execute(['tz1' => $zona, 'tz2' => $zona]);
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
}
