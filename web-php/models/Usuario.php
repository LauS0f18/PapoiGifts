<?php
// Consultas de la tabla usuarios.
class Usuario extends Modelo
{
    public function buscarPorCorreo(string $correo): ?array
    {
        $st = $this->db->prepare(
            'SELECT id_usuario, nombre, correo, password_hash FROM usuarios WHERE correo = :correo'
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
}