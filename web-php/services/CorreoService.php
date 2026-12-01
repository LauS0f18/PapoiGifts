<?php
// El autoload de index.php no incluye services/plantillas, por eso se carga aquí.
require_once BASE_PATH . '/services/plantillas/PlantillaFactory.php';
// Arma y envía los correos de la app usando la plantilla de la temática.
// El módulo de sorteo puede reutilizar enviarAsignacion() para mandar los resultados.
class CorreoService
{
    private MailService $mail;
    private Invitacion $invitaciones;
    private Intercambio $intercambios;

    public function __construct()
    {
        $this->mail         = new MailService();
        $this->invitaciones = new Invitacion();
        $this->intercambios = new Intercambio();
    }

    // Correo de confirmación de participación. Genera un token nuevo y lo guarda.
    // Devuelve null si el participante no existe o no es del organizador; true/false según el envío.
    public function enviarInvitacion(int $idGrupo, int $idParticipante, int $idUsuario): ?bool
    {
        $fila = $this->invitaciones->datosParaInvitar($idGrupo, $idParticipante, $idUsuario);
        if (!$fila) {
            return null;
        }

        $token = bin2hex(random_bytes(32)); // 64 caracteres, cabe en token_confirmacion
        $this->invitaciones->guardarToken($idParticipante, $token);

        $datos = $this->datosPlantilla($fila) + [
            'nombre'              => $fila['nombre'],
            'enlace_confirmacion' => self::urlBase() . '/confirmar/' . $token,
        ];
        $plantilla = PlantillaFactory::crear($fila['tematica'] ?? null);

        return $this->mail->enviar($fila['correo'], $fila['nombre'], $plantilla->asuntoInvitacion($datos), $plantilla->htmlInvitacion($datos));
    }

    // Correo con la asignación de un participante. Marca historial.correo_enviado según el resultado.
    public function enviarAsignacion(array $intercambio, array $grupo, array $asignacion): bool
    {
        $datos = $this->datosPlantilla($intercambio + ['nombre_grupo' => $grupo['nombre_grupo']]) + [
            'nombre'   => $asignacion['emisor_nombre'],
            'receptor' => $asignacion['receptor_nombre'],
        ];
        $plantilla = PlantillaFactory::crear($intercambio['tematica'] ?? null);

        $ok = $this->mail->enviar($asignacion['emisor_correo'], $asignacion['emisor_nombre'], $plantilla->asuntoAsignacion($datos), $plantilla->htmlAsignacion($datos));
        $this->intercambios->marcarCorreo((int) $intercambio['id_intercambio'], (int) $asignacion['id_emisor'], $ok);
        return $ok;
    }

    // Vista previa con los datos del formulario (sin enviar nada ni tocar la BD).
    public function vistaPrevia(array $d): array
    {
        $plantilla = PlantillaFactory::crear($d['tematica'] ?? null);
        $datos = $d + ['nombre' => 'Participante', 'receptor' => 'Nombre de tu amigo secreto'];
        return ['asunto' => $plantilla->asuntoAsignacion($datos), 'html' => $plantilla->htmlAsignacion($datos)];
    }

    // Fila de BD (fecha_evento, direccion_texto, ...) -> claves que entienden las plantillas.
    private function datosPlantilla(array $fila): array
    {
        $fecha = !empty($fila['fecha_evento']) ? FormatoFecha::desdeBD($fila['fecha_evento']) : null;
        return [
            'nombre_grupo'    => $fila['nombre_grupo'] ?? '',
            'fecha_texto'     => $fecha ? FormatoFecha::textoConDia($fecha) : null,
            'hora_texto'      => $fecha ? FormatoFecha::hora($fecha) . ' h' : null,
            'direccion_texto' => $fila['direccion_texto'] ?? null,
            'url_ubicacion'   => $fila['url_ubicacion'] ?? null,
            'mensaje'         => $fila['mensaje_personalizado'] ?? null,
            'imagen_url'      => StorageService::urlPublica($fila['imagen_tarjeta'] ?? null),
            'reprogramado'    => !empty($fila['reprogramado']),
        ];
    }

    public static function urlBase(): string
    {
        $env = rtrim((string) getenv('APP_URL'), '/');
        if ($env !== '') {
            return $env;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
}
