<?php
// controllers/ParticipanteController.php
// Alta, edición, baja lógica y reenvío de invitaciones de participantes (panel del organizador).
// Todas las acciones exigen sesión, token CSRF y que el grupo pertenezca al organizador.
// Al terminar redirigen a /grupos/{id} con un mensaje flash que muestra la vista participantes.php.

class ParticipanteController extends Controller
{
    private const MENSAJES_ERROR = [
        'limite'           => 'El grupo ya tiene el máximo de %d participantes activos.',
        'correo_duplicado' => 'Ya hay un participante con ese correo en este grupo.',
        'nombre_duplicado' => 'Ya hay un participante con ese nombre en este grupo. Usa otro para distinguirlos.',
        'baja_conflicto'   => 'Ese nombre o correo lo usó antes un participante dado de baja de este grupo. Usa otros datos.',
        'no_existe'        => 'El participante no existe o ya fue dado de baja.',
        'bloqueado'        => 'No se puede dar de baja a nadie mientras haya un intercambio activo. Espera a que termine el evento.',
    ];

    // POST /grupos/{id}/participantes
    public function crear(string $id): void
    {
        [$idGrupo, $grupo, $req] = $this->preparar($id);

        [$nombre, $correo, $error] = $this->leerDatos($req);
        if ($error) {
            $this->volver($idGrupo, $error, 'error');
        }

        $res = (new Participante())->agregar($idGrupo, $nombre, $correo);
        if (!$res['ok']) {
            $this->volver($idGrupo, $this->mensajeError($res['error']), 'error');
        }

        if (!$this->enviarInvitacion($correo, $nombre, $grupo['nombre_grupo'], $res['token'])) {
            $this->volver($idGrupo, "Se agregó a $nombre, pero no se pudo enviar el correo. Usa «Reenviar invitación» para intentarlo de nuevo.", 'error');
        }

        $this->volver(
            $idGrupo,
            $res['reactivado']
                ? "$nombre ya estaba en el historial del grupo: se reactivó y se le envió una invitación nueva."
                : "Invitación enviada a $correo.",
            'ok'
        );
    }

    // POST /grupos/{id}/participantes/{id_participante}/editar
    // Si cambia el correo, deja de estar confirmado y se envía una invitación nueva a ese correo.
    public function editar(string $id, string $id_participante): void
    {
        [$idGrupo, $grupo, $req] = $this->preparar($id);

        [$nombre, $correo, $error] = $this->leerDatos($req);
        if ($error) {
            $this->volver($idGrupo, $error, 'error');
        }

        $res = (new Participante())->actualizar((int) $id_participante, $idGrupo, $nombre, $correo);
        if (!$res['ok']) {
            $this->volver($idGrupo, $this->mensajeError($res['error']), 'error');
        }

        if ($res['token'] === null) {
            $this->volver($idGrupo, 'Participante actualizado.', 'ok');
        }

        if (!$this->enviarInvitacion($correo, $nombre, $grupo['nombre_grupo'], $res['token'])) {
            $this->volver($idGrupo, 'Participante actualizado, pero no se pudo enviar la invitación al nuevo correo. Usa «Reenviar invitación».', 'error');
        }
        $this->volver($idGrupo, 'Participante actualizado. Se envió una invitación al nuevo correo.', 'ok');
    }

    // POST /grupos/{id}/participantes/{id_participante}/eliminar
    // Baja lógica: se conserva la fila y su historial. Bloqueada con un intercambio activo.
    public function eliminar(string $id, string $id_participante): void
    {
        [$idGrupo] = $this->preparar($id);

        $resultado = (new Participante())->darDeBaja((int) $id_participante, $idGrupo);

        if ($resultado === 'ok') {
            $this->volver($idGrupo, 'Participante dado de baja. Su historial se conserva.', 'ok');
        }
        $this->volver($idGrupo, $this->mensajeError($resultado), 'error');
    }

    // POST /grupos/{id}/participantes/{id_participante}/reenviar
    // Genera un token nuevo (el anterior deja de servir) y reenvía la invitación de confirmación.
    // El reenvío del correo de asignación del sorteo es del módulo de Sorteo, no de este.
    public function reenviar(string $id, string $id_participante): void
    {
        [$idGrupo, $grupo] = $this->preparar($id);

        $modelo = new Participante();
        $p = $modelo->buscar((int) $id_participante, $idGrupo);
        if ($p === null) {
            $this->volver($idGrupo, $this->mensajeError('no_existe'), 'error');
        }
        if ($p['correo_confirmado']) {
            $this->volver($idGrupo, $p['nombre'] . ' ya confirmó su participación.', 'error');
        }

        $token = $modelo->regenerarToken((int) $id_participante, $idGrupo);
        if ($token === null) {
            $this->volver($idGrupo, 'No se pudo generar un enlace nuevo. Intenta de nuevo.', 'error');
        }

        if (!$this->enviarInvitacion($p['correo'], $p['nombre'], $grupo['nombre_grupo'], $token)) {
            $this->volver($idGrupo, 'No se pudo enviar el correo. Intenta de nuevo en unos minutos.', 'error');
        }
        $this->volver($idGrupo, 'Invitación reenviada a ' . $p['correo'] . '.', 'ok');
    }

    // ------------------------------------------------------------------ auxiliares

    // Sesión + CSRF + grupo del organizador. Devuelve [id del grupo, grupo, Request].
    private function preparar(string $id): array
    {
        $this->requerirLogin();
        $req = new Request();

        if (!Session::validarCsrf($req->post('csrf_token'))) {
            http_response_code(419);
            exit('Sesión expirada. Recarga la página e inténtalo de nuevo.');
        }

        $idGrupo = (int) $id;
        $grupo = (new Grupo())->buscar($idGrupo, (int) $_SESSION['id_usuario']);
        if (!$grupo) {
            http_response_code(404);
            exit('Grupo no encontrado');
        }
        return [$idGrupo, $grupo, $req];
    }

    // Nombre y correo del formulario, normalizados y validados. Devuelve [nombre, correo, error|null].
    private function leerDatos(Request $req): array
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', (string) $req->post('nombre', '')));
        $correo = mb_strtolower((string) $req->post('correo', ''));

        $v = (new Validator(['nombre' => $nombre, 'correo' => $correo]))
            ->requerido('nombre', 'El nombre es obligatorio.')
            ->longitudMax('nombre', 100, 'El nombre no puede pasar de 100 caracteres.')
            ->requerido('correo', 'El correo es obligatorio.')
            ->correo('correo')
            ->longitudMax('correo', 150, 'El correo no puede pasar de 150 caracteres.');

        return [$nombre, $correo, $v->primerError()];
    }

    private function mensajeError(string $codigo): string
    {
        $m = self::MENSAJES_ERROR[$codigo] ?? 'No se pudo completar la acción.';
        return sprintf($m, Participante::LIMITE_POR_GRUPO);
    }

    // Correo con el enlace /confirmar/{token}. Devuelve false si no se pudo enviar.
    // Usa MailService::enviar($correo, $nombre, $asunto, $html): bool, el mismo contrato que ya
    // usa AuthController. Mientras ese servicio no exista o falle, no se rompe la petición: el
    // participante queda guardado como pendiente y el organizador puede reenviar la invitación.
    private function enviarInvitacion(string $correo, string $nombre, string $nombreGrupo, string $token): bool
    {
        $enlace = APP_URL . '/confirmar/' . $token;
        $n = htmlspecialchars($nombre);
        $g = htmlspecialchars($nombreGrupo);
        $e = htmlspecialchars($enlace);
        $dias = Participante::DIAS_TOKEN;

        $html = "<p>Hola $n,</p>
<p>Te invitaron a participar en el intercambio de regalos «<strong>$g</strong>» en PapoiGift.</p>
<p>Confirma tu participación aquí (no necesitas crear una cuenta):</p>
<p><a href=\"$e\">Confirmar mi participación</a></p>
<p>El enlace vence en $dias días. Si no esperabas este correo, puedes ignorarlo.</p>";

        // El búfer evita que se cuele texto suelto (p. ej. si MailService.php aún es un archivo
        // de comentarios sin etiqueta <?php) y rompa el redirect posterior.
        ob_start();
        try {
            return (bool) (new MailService())->enviar($correo, $nombre, "Confirma tu participación en «{$nombreGrupo}» - PapoiGift", $html);
        } catch (Throwable $ex) {
            error_log('ParticipanteController: no se pudo enviar la invitación a ' . $correo . ': ' . $ex->getMessage());
            return false;
        } finally {
            ob_end_clean();
        }
    }

    // Guarda el mensaje flash y regresa al panel de participantes del grupo.
    private function volver(int $idGrupo, string $mensaje, string $tipo): never
    {
        $_SESSION['flash_participantes'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
        $this->redirigir('/grupos/' . $idGrupo);
    }
}
