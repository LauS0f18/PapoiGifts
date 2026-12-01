<?php
// Crear, listar, editar y eliminar grupos.
// controllers/GrupoController.php
// Maneja las pantallas de grupos. Por ahora solo el dashboard "Mis grupos".

class GrupoController extends Controller
{
    // GET /grupos
    // Pasa a la vista: $nombre_usuario (string) y $grupos (array).
    // Cada grupo: id_grupo, nombre_grupo, tematica|null, fecha_texto|null,
    //             estado ('en_curso'|'sin_sorteo'), num_participantes.
    public function index(): void
    {
        $this->requerirLogin();
        $this->mostrarIndex();
    }

    private function mostrarIndex(?string $error_grupo = null, string $nombre_grupo_old = ''): void
    {
        $nombre_usuario = $_SESSION['nombre'] ?? '';
        (new Intercambio())->finalizarVencidos();
        $grupos         = (new Grupo())->delUsuario((int)$_SESSION['id_usuario']);
        $csrf_token     = Session::tokenCsrf();

        $this->vista('dashboard/grupos', compact(
            'nombre_usuario',
            'grupos',
            'csrf_token',
            'error_grupo',
            'nombre_grupo_old'
        ));
    }
    // GET /grupos/{id}
    public function ver(string $id): void
    {
        $this->requerirLogin();
        $this->mostrarGrupo((int)$id);
    }

    private function mostrarGrupo(int $id, ?string $error_editar = null, string $nombre_old = ''): void
    {
        $modelo = new Grupo();
        (new Intercambio())->finalizarVencidos();
        $grupo  = $modelo->buscar($id, (int)$_SESSION['id_usuario']);
        if (!$grupo) {
            http_response_code(404);
            exit('Grupo no encontrado');
        }

        $participantes = $modelo->participantes($id);
        $csrf_token    = Session::tokenCsrf();

        $intercambio = ['fecha_texto' => '', 'hora_texto' => '', 'fecha_input' => ''];
        $seguimiento = [];
        $modeloIntercambio = new Intercambio();
        $activoActual = $modeloIntercambio->activoDeGrupo($id);
        if ($activoActual) {
            $fechaEvento = FormatoFecha::desdeBD($activoActual['fecha_evento']);
            $intercambio = [
                'fecha_texto' => FormatoFecha::texto($fechaEvento),
                'hora_texto'  => FormatoFecha::hora($fechaEvento) . ' h',
                'fecha_input' => $fechaEvento->format('Y-m-d\TH:i'),
            ];
            $seguimiento = $modeloIntercambio->seguimientoEnvios((int)$activoActual['id_intercambio']);
        }
        $ediciones = (new Historial())->ediciones($id);

        $sorteos_previos = (new Historial())->totalEdiciones($id);
        $this->vista('dashboard/grupo', compact(
            'grupo',
            'participantes',
            'csrf_token',
            'intercambio',
            'seguimiento',
            'ediciones',
            'error_editar',
            'nombre_old',
            'sorteos_previos'
        ));
    }

    // POST /grupos
    public function crear(): void
    {
        $this->requerirLogin();
        $req = new Request();
        $this->exigirCsrf($req);

        $idUsuario = (int)$_SESSION['id_usuario'];
        $nombre    = (string)$req->post('nombre_grupo', '');
        $modelo    = new Grupo();

        $v = new Validator(['nombre_grupo' => $nombre]);
        $v->requerido('nombre_grupo', 'Escribe un nombre para el grupo.')
            ->longitudMax('nombre_grupo', 100);
        $error = $v->primerError();

        // Integrantes: se ignoran las filas totalmente vacías
        $integrantes = [];
        if (!$error) {
            $correos = $nombres = [];
            foreach ((array)$req->post('integrantes', []) as $fila) {
                $n = trim((string)($fila['nombre'] ?? ''));
                $c = mb_strtolower(trim((string)($fila['correo'] ?? '')));
                if ($n === '' && $c === '') {
                    continue;
                }
                if ($n === '' || mb_strlen($n) > 100 || !filter_var($c, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Cada integrante necesita un nombre y un correo válido.';
                    break;
                }
                if (in_array($c, $correos, true) || in_array(mb_strtolower($n), $nombres, true)) {
                    $error = 'Hay integrantes con nombre o correo repetido.';
                    break;
                }
                $correos[] = $c;
                $nombres[] = mb_strtolower($n);
                $integrantes[] = ['nombre' => $n, 'correo' => $c];
            }
            if (!$error && count($integrantes) > 49) {
                $error = 'Máximo 50 participantes contando al anfitrión.';
            }
        }

        if (!$error && $modelo->existeNombre($idUsuario, $nombre)) {
            $error = 'Ya tienes un grupo con ese nombre.';
        }

        if (!$error) {
            try {
                $res = $modelo->crear($idUsuario, $nombre, $integrantes);
            } catch (PDOException $e) {
                $error = 'No se pudo crear el grupo. Revisa que no haya correos repetidos.';
            }
        }

        if ($error) {
            $this->mostrarIndex($error, $nombre);
            return;
        }

        // Invitación de confirmación a cada invitado (el anfitrión ya entra confirmado).
        set_time_limit(120);
        $correos   = new CorreoService();
        $porCorreo = [];
        foreach ($modelo->participantes($res['id_grupo']) as $p) {
            $porCorreo[$p['correo']] = (int)$p['id_participante'];
        }
        foreach ($res['invitaciones'] as $inv) {
            $idPart = $porCorreo[$inv['correo']] ?? null;
            if ($idPart === null) {
                continue;
            }
            try {
                $correos->enviarInvitacion($res['id_grupo'], $idPart, $idUsuario);
            } catch (Throwable $e) {
                error_log('Grupo: no se pudo enviar la invitación a ' . $inv['correo'] . ': ' . $e->getMessage());
            }
        }
        $this->redirigir('/grupos/' . $res['id_grupo']);
    }

    // POST /grupos/{id}/editar
    public function editar(string $id): void
    {
        $this->requerirLogin();
        $req = new Request();
        $this->exigirCsrf($req);

        $idUsuario = (int)$_SESSION['id_usuario'];
        $nombre    = (string)$req->post('nombre_grupo', '');
        $modelo    = new Grupo();

        if (!$modelo->buscar((int)$id, $idUsuario)) {
            http_response_code(404);
            exit('Grupo no encontrado');
        }

        $v = new Validator(['nombre_grupo' => $nombre]);
        $v->requerido('nombre_grupo', 'Escribe un nombre para el grupo.')
            ->longitudMax('nombre_grupo', 100);
        $error = $v->primerError();

        if (!$error && $modelo->existeNombre($idUsuario, $nombre, (int)$id)) {
            $error = 'Ya tienes un grupo con ese nombre.';
        }

        if ($error) {
            $this->mostrarGrupo((int)$id, $error, $nombre);
            return;
        }

        $modelo->actualizar((int)$id, $idUsuario, $nombre);
        $this->redirigir('/grupos/' . (int)$id);
    }

    // POST /grupos/{id}/eliminar
    public function eliminar(string $id): void
    {
        $this->requerirLogin();
        $req = new Request();
        $this->exigirCsrf($req);

        $idUsuario = (int)$_SESSION['id_usuario'];
        $modelo    = new Grupo();
        $grupo     = $modelo->buscar((int)$id, $idUsuario);

        if (!$grupo) {
            http_response_code(404);
            exit('Grupo no encontrado');
        }
        // Con un sorteo activo el grupo está bloqueado
        if ($grupo['estado'] === 'en_curso') {
            $this->redirigir('/grupos/' . (int)$id);
        }

        $modelo->eliminar((int)$id, $idUsuario);
        $this->redirigir('/grupos');
    }

    private function exigirCsrf(Request $req): void
    {
        if (!Session::validarCsrf($req->post('csrf_token'))) {
            http_response_code(419);
            exit('Sesión expirada. Recarga la página e inténtalo de nuevo.');
        }
    }
}
