<?php
// Consultas de la tabla usuarios.
class Usuario extends Modelo
{
    public function buscarPorCorreo(string $correo): ?array
    {
        $st = $this->db->prepare(
                        'SELECT id_usuario, nombre, correo, password_hash, correo_verificado FROM usuarios WHERE correo = :correo'
        );
        $st->execute(['correo' => $correo]);
        return $st->fetch() ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $st = $this->db->prepare('SELECT id_usuario, nombre, correo FROM usuarios WHERE id_usuario = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    // Devuelve el id nuevo, o null si el correo ya existe.
    public function crear(string $nombre, string $correo, string $passwordHash): ?int
    {
        try {
            $st = $this->db->prepare(
                'INSERT INTO usuarios (nombre, correo, password_hash)
                 VALUES (:nombre, :correo, :hash) RETURNING id_usuario'
            );
            $st->execute(['nombre' => $nombre, 'correo' => $correo, 'hash' => $passwordHash]);
            return (int) $st->fetchColumn();
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') { // unique_violation
                return null;
            }
            throw $e;
        }
    }

    public function actualizarPassword(int $idUsuario, string $passwordHash): void
    {
        $st = $this->db->prepare('UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id');
        $st->execute(['hash' => $passwordHash, 'id' => $idUsuario]);
    }

    // Igual que buscarPorId, pero incluye el hash para verificar la contraseña actual.
    public function buscarConHashPorId(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT id_usuario, nombre, correo, password_hash FROM usuarios WHERE id_usuario = :id'
        );
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    // Cambia el correo y, si se manda, la contraseña. Devuelve false si el correo ya lo usa otra cuenta.
    // Al cambiar la contraseña también se invalidan los enlaces de recuperación que sigan pendientes.
    public function actualizarCredenciales(int $idUsuario, string $correo, ?string $passwordHash): bool
    {
        $this->db->beginTransaction();
        try {
            // El anfitrión también es un participante de cada uno de sus grupos: se actualiza su correo.
            $this->db->prepare(
                'UPDATE participantes SET correo = :nuevo
                 WHERE correo = (SELECT correo FROM usuarios WHERE id_usuario = :u1)
                   AND id_grupo IN (SELECT id_grupo FROM grupos WHERE id_usuario = :u2)'
            )->execute(['nuevo' => $correo, 'u1' => $idUsuario, 'u2' => $idUsuario]);
            $this->db->prepare('UPDATE usuarios SET correo = :correo WHERE id_usuario = :id')
                ->execute(['correo' => $correo, 'id' => $idUsuario]);
            if ($passwordHash !== null) {
                $this->db->prepare('UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id')
                    ->execute(['hash' => $passwordHash, 'id' => $idUsuario]);
                $this->db->prepare('UPDATE password_resets SET usado = TRUE WHERE id_usuario = :id AND usado = FALSE')
                    ->execute(['id' => $idUsuario]);
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            if ($e->getCode() === '23505') { // unique_violation: el correo ya existe
                return false;
            }
            throw $e;
        }
    }

    // Borra la cuenta y todo lo que depende de ella. Las llaves foráneas no tienen ON DELETE CASCADE,
    // así que se borra de abajo hacia arriba, todo en una sola transacción (o se borra todo o nada).
    public function eliminar(int $idUsuario): void
    {
        $misGrupos        = 'SELECT id_grupo FROM grupos WHERE id_usuario = :u';
        $misIntercambios  = "SELECT id_intercambio FROM intercambios WHERE id_grupo IN ($misGrupos)";
        $misParticipantes = "SELECT id_participante FROM participantes WHERE id_grupo IN ($misGrupos)";

        $pasos = [
            "DELETE FROM historial WHERE id_intercambio IN ($misIntercambios)
                OR id_emisor IN ($misParticipantes) OR id_receptor IN ($misParticipantes)",
            "DELETE FROM asistencia WHERE id_intercambio IN ($misIntercambios)
                OR id_participante IN ($misParticipantes)",
            "DELETE FROM intercambios WHERE id_grupo IN ($misGrupos)",
            "DELETE FROM participantes WHERE id_grupo IN ($misGrupos)",
            'DELETE FROM grupos WHERE id_usuario = :u',
            'DELETE FROM password_resets WHERE id_usuario = :u',
            'DELETE FROM usuarios WHERE id_usuario = :u',
        ];

        $this->db->beginTransaction();
        try {
            foreach ($pasos as $sql) {
                $this->db->prepare($sql)->execute(['u' => $idUsuario]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

        // Guarda el hash del token de verificación (vigencia 24 h).
    // Devuelve false si ya se envió uno hace menos de 2 minutos o si la cuenta ya está verificada.
    public function guardarTokenVerificacion(int $idUsuario, string $tokenHash): bool
    {
        $st = $this->db->prepare(
            "UPDATE usuarios
             SET token_verificacion = :hash, token_verificacion_expira = NOW() + INTERVAL '24 hours'
             WHERE id_usuario = :id AND correo_verificado = FALSE
               AND (token_verificacion_expira IS NULL
                    OR token_verificacion_expira < NOW() + INTERVAL '23 hours 58 minutes')"
        );
        $st->execute(['hash' => $tokenHash, 'id' => $idUsuario]);
        return $st->rowCount() > 0;
    }

    // Marca el correo como verificado si el token es válido y no venció.
    public function verificarCorreo(string $tokenHash): bool
    {
        $st = $this->db->prepare(
            'UPDATE usuarios
             SET correo_verificado = TRUE, token_verificacion = NULL, token_verificacion_expira = NULL
             WHERE token_verificacion = :hash AND token_verificacion_expira > NOW()'
        );
        $st->execute(['hash' => $tokenHash]);
        return $st->rowCount() > 0;
    }
    
}
