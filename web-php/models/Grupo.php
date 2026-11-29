<?php
// models/Grupo.php
// Consultas de grupos: listar, buscar, crear (con anfitrión e invitados), editar y eliminar.
class Grupo extends Modelo
{
    private const MESES = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
        7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    // Días que dura el enlace de confirmación de un invitado.
    private const DIAS_TOKEN = 7;

    // Grupos del usuario para el dashboard, ya con el formato que espera la vista:
    // id_grupo, nombre_grupo, tematica|null, fecha_texto|null,
    // estado ('en_curso'|'sin_sorteo'), num_participantes.
    public function delUsuario(int $idUsuario): array
    {
        $sql = "SELECT g.id_grupo, g.nombre_grupo,
                       (SELECT COUNT(*) FROM participantes p
                         WHERE p.id_grupo = g.id_grupo AND p.activo) AS num_participantes,
                       i.tematica, i.fecha_evento,
                       (i.estado = 'activo') AS en_curso
                FROM grupos g
                LEFT JOIN LATERAL (
                    SELECT tematica, fecha_evento, estado
                    FROM intercambios
                    WHERE id_grupo = g.id_grupo
                    ORDER BY no_intercambio DESC
                    LIMIT 1
                ) i ON TRUE
                WHERE g.id_usuario = :usuario
                ORDER BY g.id_grupo DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario' => $idUsuario]);

        $grupos = [];
        foreach ($stmt->fetchAll() as $f) {
            $grupos[] = [
                'id_grupo'          => (int)$f['id_grupo'],
                'nombre_grupo'      => $f['nombre_grupo'],
                'tematica'          => $f['tematica'],
                'fecha_texto'       => $f['fecha_evento'] ? $this->fechaTexto($f['fecha_evento']) : null,
                'estado'            => $f['en_curso'] ? 'en_curso' : 'sin_sorteo',
                'num_participantes' => (int)$f['num_participantes'],
            ];
        }
        return $grupos;
    }

    // Un grupo, solo si pertenece al usuario (si no, devuelve null: así no se ven grupos ajenos).
    // Incluye: id_grupo, nombre_grupo, tematica|null, estado ('en_curso'|'sin_sorteo').
    public function buscar(int $idGrupo, int $idUsuario): ?array
    {
        $sql = "SELECT g.id_grupo, g.nombre_grupo, i.tematica,
                       (i.estado = 'activo') AS en_curso
                FROM grupos g
                LEFT JOIN LATERAL (
                    SELECT tematica, estado
                    FROM intercambios
                    WHERE id_grupo = g.id_grupo
                    ORDER BY no_intercambio DESC
                    LIMIT 1
                ) i ON TRUE
                WHERE g.id_grupo = :grupo AND g.id_usuario = :usuario";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['grupo' => $idGrupo, 'usuario' => $idUsuario]);
        $f = $stmt->fetch();
        if (!$f) {
            return null;
        }

        return [
            'id_grupo'     => (int)$f['id_grupo'],
            'nombre_grupo' => $f['nombre_grupo'],
            'tematica'     => $f['tematica'],
            'estado'       => $f['en_curso'] ? 'en_curso' : 'sin_sorteo',
        ];
    }

        // Participantes confirmados del grupo, solo entre los ids indicados.
    // Devuelve [id_participante => ['nombre' => ..., 'correo' => ...]].
    public function confirmados(int $idGrupo, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }

        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT id_participante, nombre, correo
             FROM participantes
             WHERE id_grupo = ? AND activo AND correo_confirmado
               AND id_participante IN ($marcas)
             ORDER BY id_participante"
        );
        $stmt->execute(array_merge([$idGrupo], $ids));

        $confirmados = [];
        foreach ($stmt->fetchAll() as $f) {
            $confirmados[(int)$f['id_participante']] = ['nombre' => $f['nombre'], 'correo' => $f['correo']];
        }
        return $confirmados;
    }
    
    // ¿El usuario ya tiene un grupo con ese nombre? (la tabla lo prohíbe con UNIQUE).
    // $excluirId sirve al editar, para no compararse consigo mismo.
    public function existeNombre(int $idUsuario, string $nombre, ?int $excluirId = null): bool
    {
        $sql = 'SELECT 1 FROM grupos WHERE id_usuario = :usuario AND LOWER(nombre_grupo) = LOWER(:nombre)';
        $params = ['usuario' => $idUsuario, 'nombre' => $nombre];
        if ($excluirId !== null) {
            $sql .= ' AND id_grupo <> :excluir';
            $params['excluir'] = $excluirId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    // Crea el grupo, agrega al anfitrión como participante confirmado e inserta a los invitados.
    // $integrantes: arreglo de ['nombre' => ..., 'correo' => ...] ya validado por el controlador.
    // Devuelve ['id_grupo' => int, 'invitaciones' => [['nombre', 'correo', 'token'], ...]]
    // para que el módulo de correos envíe los enlaces /confirmar/{token}.
    public function crear(int $idUsuario, string $nombre, array $integrantes): array
    {
        $this->db->beginTransaction();
        try {
            // 1) Grupo
            $stmt = $this->db->prepare(
                'INSERT INTO grupos (id_usuario, nombre_grupo) VALUES (:usuario, :nombre) RETURNING id_grupo'
            );
            $stmt->execute(['usuario' => $idUsuario, 'nombre' => $nombre]);
            $idGrupo = (int)$stmt->fetchColumn();

            // 2) Anfitrión: entra confirmado, sin token ni invitación
            $stmt = $this->db->prepare(
                'INSERT INTO participantes (id_grupo, nombre, correo, correo_confirmado)
                 SELECT :grupo, nombre, correo, TRUE FROM usuarios WHERE id_usuario = :usuario'
            );
            $stmt->execute(['grupo' => $idGrupo, 'usuario' => $idUsuario]);

            // 3) Invitados: cada uno con su token de confirmación
            $invitaciones = [];
            $stmt = $this->db->prepare(
                "INSERT INTO participantes (id_grupo, nombre, correo, token_confirmacion, token_expira)
                 VALUES (:grupo, :nombre, :correo, :token, NOW() + (:dias || ' days')::interval)"
            );
            foreach ($integrantes as $i) {
                $token = bin2hex(random_bytes(32)); // 64 caracteres
                $stmt->execute([
                    'grupo'  => $idGrupo,
                    'nombre' => $i['nombre'],
                    'correo' => $i['correo'],
                    'token'  => $token,
                    'dias'   => (string)self::DIAS_TOKEN,
                ]);
                $invitaciones[] = ['nombre' => $i['nombre'], 'correo' => $i['correo'], 'token' => $token];
            }

            $this->db->commit();
            return ['id_grupo' => $idGrupo, 'invitaciones' => $invitaciones];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Cambia el nombre del grupo (solo si es del usuario). Devuelve true si se actualizó.
    public function actualizar(int $idGrupo, int $idUsuario, string $nombre): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE grupos SET nombre_grupo = :nombre WHERE id_grupo = :grupo AND id_usuario = :usuario'
        );
        $stmt->execute(['nombre' => $nombre, 'grupo' => $idGrupo, 'usuario' => $idUsuario]);
        return $stmt->rowCount() > 0;
    }

    // Elimina el grupo y todo lo que depende de él (solo si es del usuario).
    // Las llaves foráneas no tienen ON DELETE CASCADE, así que se borra en orden.
    public function eliminar(int $idGrupo, int $idUsuario): bool
    {
        if ($this->buscar($idGrupo, $idUsuario) === null) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $porIntercambio = 'id_intercambio IN (SELECT id_intercambio FROM intercambios WHERE id_grupo = :grupo)';

            foreach ([
                "DELETE FROM historial   WHERE $porIntercambio",
                "DELETE FROM asistencia  WHERE $porIntercambio",
                'DELETE FROM intercambios  WHERE id_grupo = :grupo',
                'DELETE FROM participantes WHERE id_grupo = :grupo',
                'DELETE FROM grupos        WHERE id_grupo = :grupo',
            ] as $sql) {
                $this->db->prepare($sql)->execute(['grupo' => $idGrupo]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Participantes del grupo para la tabla
    public function participantes(int $idGrupo): array
    {
        $stmt = $this->db->prepare(
            "SELECT id_participante, nombre, correo,
                    CASE WHEN correo_confirmado THEN 'confirmado' ELSE 'pendiente' END AS estado
             FROM participantes
             WHERE id_grupo = :grupo AND activo
             ORDER BY id_participante"
        );
        $stmt->execute(['grupo' => $idGrupo]);
        return $stmt->fetchAll();
    }
    // "2026-12-24 19:00:00+00" -> "24 de diciembre de 2026" (en la zona horaria de la app).
    private function fechaTexto(string $fecha): string
    {
        $d = (new DateTime($fecha))->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $d->format('j') . ' de ' . self::MESES[(int)$d->format('n')] . ' de ' . $d->format('Y');
    }
}