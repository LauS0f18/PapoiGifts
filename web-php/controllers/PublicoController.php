<?php
// controllers/PublicoController.php
// Páginas públicas (sin login). Por ahora, la confirmación de participación por token:
//   GET  /confirmar/{token} -> tarjeta con el botón "Confirmar participación"
//   POST /confirmar/{token} -> confirma y muestra el resultado
// Confirmar es un POST (no un GET) a propósito: los antivirus y las vistas previas de correo abren
// los enlaces, y no deben confirmar a nadie por su cuenta.

class PublicoController extends Controller
{
    private const MESES = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
        7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];
    private const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

    private const ERROR_ENLACE = 'Este enlace ya se usó o ya expiró. Si ya confirmaste tu participación, no tienes que hacer nada más; si no, pídele al organizador que te reenvíe la invitación.';

    // GET /confirmar/{token}
    public function confirmar(string $token): void
    {
        $p = $this->participanteDeToken($token);
        if ($p === null) {
            $this->mostrarError(self::ERROR_ENLACE);
            return;
        }
        $this->mostrarTarjeta($p, $token, null);
    }

    // POST /confirmar/{token}
    public function procesarConfirmacion(string $token): void
    {
        $modelo = new Participante();

        // CSRF: si falló, se vuelve a mostrar la tarjeta (con token nuevo) para reintentar.
        if (!Session::validarCsrf($_POST['csrf_token'] ?? null)) {
            $p = $this->participanteDeToken($token);
            if ($p === null) {
                $this->mostrarError(self::ERROR_ENLACE);
            } else {
                $this->mostrarTarjeta($p, $token, 'Tu sesión expiró. Vuelve a presionar el botón para confirmar.');
            }
            return;
        }

        $confirmado = $this->tokenValido($token) ? $modelo->confirmarPorToken($token) : null;
        if ($confirmado === null) {
            $this->mostrarError(self::ERROR_ENLACE);
            return;
        }

        $evento = $this->textoEvento((int) $confirmado['id_grupo']);
        $this->vista('publico/confirmado', [
            'nombre_grupo' => $confirmado['nombre_grupo'],
            'fecha_texto'  => $evento['fecha_texto'],
            'hora_texto'   => $evento['hora_texto'],
        ]);
    }

    // ------------------------------------------------------------------ auxiliares

    // Los tokens son 64 caracteres hexadecimales: cualquier otra cosa ni se consulta en la BD.
    private function tokenValido(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/', $token);
    }

    private function participanteDeToken(string $token): ?array
    {
        return $this->tokenValido($token) ? (new Participante())->porToken($token) : null;
    }

    private function mostrarTarjeta(array $p, string $token, ?string $error): void
    {
        $evento = $this->textoEvento((int) $p['id_grupo']);
        $this->vista('publico/confirmar', [
            'error'               => $error,
            'token'               => $token,
            'nombre_participante' => $p['nombre'],
            'nombre_grupo'        => $p['nombre_grupo'],
            'fecha_texto'         => $evento['fecha_texto'],
            'hora_texto'          => $evento['hora_texto'],
            'csrf_token'          => Session::tokenCsrf(),
        ]);
    }

    // Enlace inválido, usado o vencido: la vista muestra solo el mensaje, sin botón.
    private function mostrarError(string $mensaje): void
    {
        http_response_code(404);
        $this->vista('publico/confirmar', [
            'error'               => $mensaje,
            'token'               => '',
            'nombre_participante' => '',
            'nombre_grupo'        => '',
            'fecha_texto'         => '',
            'hora_texto'          => '',
            'csrf_token'          => Session::tokenCsrf(),
        ]);
    }

    // Fecha y hora del intercambio activo del grupo, ya con formato ("Sábado, 21 de noviembre de 2026"
    // y "19:00 h"), en la zona horaria de la app. Cadenas vacías si el grupo aún no tiene sorteo.
    private function textoEvento(int $idGrupo): array
    {
        $fecha = (new Participante())->fechaEventoActivo($idGrupo);
        if ($fecha === null) {
            return ['fecha_texto' => '', 'hora_texto' => ''];
        }

        $d = (new DateTime($fecha))->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return [
            'fecha_texto' => ucfirst(self::DIAS[(int) $d->format('w')]) . ', ' . $d->format('j')
                           . ' de ' . self::MESES[(int) $d->format('n')] . ' de ' . $d->format('Y'),
            'hora_texto'  => $d->format('H:i') . ' h',
        ];
    }
}
