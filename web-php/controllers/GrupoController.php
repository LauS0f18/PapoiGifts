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
        $_SESSION['id_usuario'] = 1;
        $_SESSION['nombre'] = 'Ana';
        $this->requerirLogin();

        $nombre_usuario = $_SESSION['nombre'] ?? 'Ana';

        // DATOS DE PRUEBA: reemplazar por Grupo::delUsuario($_SESSION['id_usuario'])
        $grupos = [
            [
                'id_grupo' => 1,
                'nombre_grupo' => 'Navidad Familia',
                'tematica' => 'Navidad',
                'fecha_texto' => '24 de diciembre de 2026',
                'estado' => 'en_curso',
                'num_participantes' => 12
            ],
            [
                'id_grupo' => 2,
                'nombre_grupo' => 'Oficina',
                'tematica' => null,
                'fecha_texto' => null,
                'estado' => 'sin_sorteo',
                'num_participantes' => 5
            ],
            [
                'id_grupo' => 3,
                'nombre_grupo' => 'Amigos de la prepa',
                'tematica' => 'Halloween',
                'fecha_texto' => '31 de octubre de 2026',
                'estado' => 'en_curso',
                'num_participantes' => 8
            ],
        ];

        $csrf_token = Session::tokenCsrf();

        $this->vista('dashboard/grupos', compact('nombre_usuario', 'grupos', 'csrf_token'));
    }
}
