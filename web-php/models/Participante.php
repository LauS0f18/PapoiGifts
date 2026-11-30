<?php
// models/Participante.php
// Consultas de la tabla participantes y de sus tokens de confirmación.
//
// Reglas que vive aquí (para que ningún controlador pueda saltárselas):
//  - Baja lógica: activo = FALSE. La fila se conserva porque historial/asistencia la referencian.
//  - Máximo 50 participantes activos por grupo (el anfitrión cuenta como uno).
//  - Sin bajas mientras el grupo tenga un intercambio con estado 'activo'.
//  - La tabla tiene UNIQUE (id_grupo, nombre) y UNIQUE (id_grupo, correo) que incluyen a los
//    inactivos, así que volver a agregar a alguien dado de baja REACTIVA su fila en vez de insertar.
//
// Los métodos que pueden fallar por una regla de negocio devuelven un código de error
// ('limite', 'correo_duplicado', ...) y el controlador decide el mensaje.

class Participante extends Modelo
{
    // Tope máximo de participantes activos por grupo (incluye al anfitrión).
    public const LIMITE_POR_GRUPO = 50;

    // Días de vigencia del enlace de confirmación.
    public const DIAS_TOKEN = 7;

    // ------------------------------------------------------------------ lecturas

    // Participantes activos del grupo (sin tokens: la lista nunca debe exponerlos).
    // Devuelve: id_participante, nombre, correo, estado ('confirmado'|'pendiente').
    public function porGrupo(int $idGrupo): array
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

    // Un participante activo del grupo (null si no existe, no pertenece o está de baja).
    public function buscar(int $idParticipante, int $idGrupo): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_participante, id_grupo, nombre, correo, correo_confirmado
             FROM participantes
             WHERE id_participante = :id AND id_grupo = :grupo AND activo'
        );
        $stmt->execute(['id' => $idParticipante, 'grupo' => $idGrupo]);
        $fila = $stmt->fetch();
        if (!$fila) {
            return null;
        }
        $fila['correo_confirmado'] = (bool) $fila['correo_confirmado'];
        return $fila;
    }

    // Participantes activos del grupo (incluye al anfitrión).
    public function contarActivos(int $idGrupo): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM participantes WHERE id_grupo = :grupo AND activo');
        $stmt->execute(['grupo' => $idGrupo]);
        return (int) $stmt->fetchColumn();
    }

    // ¿El grupo tiene un intercambio en curso? Usa el mismo criterio que el dashboard
    // (intercambios.estado = 'activo'); pasar a 'finalizado' le toca al módulo de Sorteo.
    public function grupoTieneIntercambioActivo(int $idGrupo): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM intercambios WHERE id_grupo = :grupo AND estado = 'activo' LIMIT 1"
        );
        $stmt->execute(['grupo' => $idGrupo]);
        return (bool) $stmt->fetchColumn();
    }

    // Fecha del intercambio activo del grupo (para la página pública), o null si no hay.
    public function fechaEventoActivo(int $idGrupo): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT fecha_evento FROM intercambios
             WHERE id_grupo = :grupo AND estado = 'activo'
             ORDER BY no_intercambio DESC LIMIT 1"
        );
        $stmt->execute(['grupo' => $idGrupo]);
        $fecha = $stmt->fetchColumn();
        return $fecha ? (string) $fecha : null;
    }

    // ------------------------------------------------------------------ alta

    // Agrega un participante pendiente de confirmación (o reactiva a uno dado de baja).
    // Todo ocurre en una transacción con el grupo bloqueado, así dos altas simultáneas
    // no pueden pasarse del límite de 50.
    //
    // Éxito:  ['ok' => true, 'id_participante' => int, 'token' => string, 'reactivado' => bool]
    // Fallo:  ['ok' => false, 'error' => 'correo_duplicado'|'nombre_duplicado'|'baja_conflicto'|'limite']
    public function agregar(int $idGrupo, string $nombre, string $correo): array
    {
        $this->db->beginTransaction();
        try {
            $this->bloquearGrupo($idGrupo);

            // Filas del grupo (activas o no) que chocan por correo o por nombre, sin importar mayúsculas.
            $choques = $this->choques($idGrupo, $nombre, $correo, null);

            $inactivas = [];
            foreach ($choques as $c) {
                if ($c['activo']) {
                    $this->db->rollBack();
                    return ['ok' => false, 'error' => $this->mismoCorreo($c, $correo) ? 'correo_duplicado' : 'nombre_duplicado'];
                }
                $inactivas[(int) $c['id_participante']] = true;
            }

            // Nombre y correo pertenecen a dos personas distintas dadas de baja: no hay fila que reactivar.
            if (count($inactivas) > 1) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'baja_conflicto'];
            }

            if ($this->contarActivos($idGrupo) >= self::LIMITE_POR_GRUPO) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'limite'];
            }

            $token = $this->nuevoToken();

            if ($inactivas) {
                // Misma persona que vuelve: se reactiva su fila para conservar su historial.
                $idExistente = (int) array_key_first($inactivas);
                $this->db->prepare(
                    'UPDATE participantes
                     SET nombre = :nombre, correo = :correo, activo = TRUE, correo_confirmado = FALSE,
                         token_confirmacion = :token, token_expira = NOW() + make_interval(days => :dias)
                     WHERE id_participante = :id'
                )->execute([
                    'nombre' => $nombre, 'correo' => $correo, 'token' => $token,
                    'dias' => self::DIAS_TOKEN, 'id' => $idExistente,
                ]);
                $id = $idExistente;
                $reactivado = true;
            } else {
                $stmt = $this->db->prepare(
                    'INSERT INTO participantes (id_grupo, nombre, correo, token_confirmacion, token_expira)
                     VALUES (:grupo, :nombre, :correo, :token, NOW() + make_interval(days => :dias))
                     RETURNING id_participante'
                );
                $stmt->execute([
                    'grupo' => $idGrupo, 'nombre' => $nombre, 'correo' => $correo,
                    'token' => $token, 'dias' => self::DIAS_TOKEN,
                ]);
                $id = (int) $stmt->fetchColumn();
                $reactivado = false;
            }

            $this->db->commit();
            return ['ok' => true, 'id_participante' => $id, 'token' => $token, 'reactivado' => $reactivado];
        } catch (PDOException $e) {
            $this->db->rollBack();
            if ($e->getCode() === '23505') { // unique_violation (carrera extrema): se trata como duplicado
                return ['ok' => false, 'error' => 'correo_duplicado'];
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------ edición

    // Actualiza nombre y correo de un participante activo. Si el correo cambia, la confirmación
    // se invalida y se genera un token nuevo para reenviar la invitación.
    //
    // Éxito:  ['ok' => true, 'token' => string|null]   (token solo si el correo cambió)
    // Fallo:  ['ok' => false, 'error' => 'no_existe'|'correo_duplicado'|'nombre_duplicado'|'baja_conflicto']
    public function actualizar(int $idParticipante, int $idGrupo, string $nombre, string $correo): array
    {
        $this->db->beginTransaction();
        try {
            $this->bloquearGrupo($idGrupo);

            $actual = $this->buscar($idParticipante, $idGrupo);
            if ($actual === null) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'no_existe'];
            }

            foreach ($this->choques($idGrupo, $nombre, $correo, $idParticipante) as $c) {
                $this->db->rollBack();
                if (!$c['activo']) {
                    return ['ok' => false, 'error' => 'baja_conflicto'];
                }
                return ['ok' => false, 'error' => $this->mismoCorreo($c, $correo) ? 'correo_duplicado' : 'nombre_duplicado'];
            }

            $correoCambio = mb_strtolower((string) $actual['correo']) !== mb_strtolower($correo);
            $token = null;

            if ($correoCambio) {
                $token = $this->nuevoToken();
                $this->db->prepare(
                    'UPDATE participantes
                     SET nombre = :nombre, correo = :correo, correo_confirmado = FALSE,
                         token_confirmacion = :token, token_expira = NOW() + make_interval(days => :dias)
                     WHERE id_participante = :id AND id_grupo = :grupo'
                )->execute([
                    'nombre' => $nombre, 'correo' => $correo, 'token' => $token,
                    'dias' => self::DIAS_TOKEN, 'id' => $idParticipante, 'grupo' => $idGrupo,
                ]);
            } else {
                $this->db->prepare(
                    'UPDATE participantes SET nombre = :nombre, correo = :correo
                     WHERE id_participante = :id AND id_grupo = :grupo'
                )->execute(['nombre' => $nombre, 'correo' => $correo, 'id' => $idParticipante, 'grupo' => $idGrupo]);
            }

            $this->db->commit();
            return ['ok' => true, 'token' => $token];
        } catch (PDOException $e) {
            $this->db->rollBack();
            if ($e->getCode() === '23505') {
                return ['ok' => false, 'error' => 'correo_duplicado'];
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------ baja lógica

    // Baja lógica (activo = FALSE) y anula el token pendiente. Se conserva la fila.
    // Devuelve: 'ok' | 'bloqueado' (hay intercambio activo) | 'no_existe'.
    public function darDeBaja(int $idParticipante, int $idGrupo): string
    {
        $this->db->beginTransaction();
        try {
            $this->bloquearGrupo($idGrupo);

            if ($this->grupoTieneIntercambioActivo($idGrupo)) {
                $this->db->rollBack();
                return 'bloqueado';
            }

            $stmt = $this->db->prepare(
                'UPDATE participantes
                 SET activo = FALSE, token_confirmacion = NULL, token_expira = NULL
                 WHERE id_participante = :id AND id_grupo = :grupo AND activo'
            );
            $stmt->execute(['id' => $idParticipante, 'grupo' => $idGrupo]);
            $baja = $stmt->rowCount() > 0;

            $this->db->commit();
            return $baja ? 'ok' : 'no_existe';
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------ tokens e invitaciones

    // Nuevo token para reenviar la invitación (solo si el participante aún no confirma).
    // Devuelve el token, o null si no existe / está de baja / ya confirmó.
    public function regenerarToken(int $idParticipante, int $idGrupo): ?string
    {
        $token = $this->nuevoToken();
        $stmt = $this->db->prepare(
            'UPDATE participantes
             SET token_confirmacion = :token, token_expira = NOW() + make_interval(days => :dias)
             WHERE id_participante = :id AND id_grupo = :grupo AND activo AND correo_confirmado = FALSE'
        );
        $stmt->execute(['token' => $token, 'dias' => self::DIAS_TOKEN, 'id' => $idParticipante, 'grupo' => $idGrupo]);
        return $stmt->rowCount() > 0 ? $token : null;
    }

    // Participante dueño de un token vigente (no expirado y activo), con el nombre de su grupo.
    public function porToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_participante, p.id_grupo, p.nombre, p.correo, g.nombre_grupo
             FROM participantes p
             JOIN grupos g ON g.id_grupo = p.id_grupo
             WHERE p.token_confirmacion = :token AND p.token_expira > NOW() AND p.activo'
        );
        $stmt->execute(['token' => $token]);
        return $stmt->fetch() ?: null;
    }

    // Confirma la participación y consume el token, todo en un solo UPDATE (un solo uso, sin
    // carreras entre dos clics). Devuelve id_participante, id_grupo, nombre, nombre_grupo o null.
    public function confirmarPorToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'UPDATE participantes p
             SET correo_confirmado = TRUE, token_confirmacion = NULL, token_expira = NULL
             FROM grupos g
             WHERE g.id_grupo = p.id_grupo
               AND p.token_confirmacion = :token AND p.token_expira > NOW() AND p.activo
             RETURNING p.id_participante, p.id_grupo, p.nombre, g.nombre_grupo'
        );
        $stmt->execute(['token' => $token]);
        return $stmt->fetch() ?: null;
    }

    // ------------------------------------------------------------------ auxiliares

    // 64 caracteres hexadecimales (cabe en token_confirmacion VARCHAR(64)).
    private function nuevoToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    // Bloquea la fila del grupo hasta el final de la transacción: serializa altas y bajas del mismo grupo.
    private function bloquearGrupo(int $idGrupo): void
    {
        $this->db->prepare('SELECT 1 FROM grupos WHERE id_grupo = :grupo FOR UPDATE')
                 ->execute(['grupo' => $idGrupo]);
    }

    // Filas del grupo (activas o no) con el mismo correo o el mismo nombre, sin distinguir mayúsculas.
    private function choques(int $idGrupo, string $nombre, string $correo, ?int $excluirId): array
    {
        $sql = 'SELECT id_participante, nombre, correo, activo FROM participantes
                WHERE id_grupo = :grupo AND (LOWER(correo) = LOWER(:correo) OR LOWER(nombre) = LOWER(:nombre))';
        $params = ['grupo' => $idGrupo, 'correo' => $correo, 'nombre' => $nombre];
        if ($excluirId !== null) {
            $sql .= ' AND id_participante <> :excluir';
            $params['excluir'] = $excluirId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function mismoCorreo(array $fila, string $correo): bool
    {
        return mb_strtolower((string) $fila['correo']) === mb_strtolower($correo);
    }
}
