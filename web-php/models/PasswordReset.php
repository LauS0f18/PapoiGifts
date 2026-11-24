<?php
// Tokens de recuperación de contraseña (tabla password_resets).
// En la BD solo se guarda el SHA-256 del token; el token real viaja únicamente por correo.
class PasswordReset extends Modelo
{
    public const VIGENCIA_MINUTOS = 60;

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    // Invalida los tokens anteriores del usuario y guarda el nuevo.
    public function crear(int $idUsuario, string $tokenHash): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE password_resets SET usado = TRUE WHERE id_usuario = :id AND usado = FALSE')
                     ->execute(['id' => $idUsuario]);
            $this->db->prepare(
                'INSERT INTO password_resets (id_usuario, token_hash, expira)
                 VALUES (:id, :hash, NOW() + make_interval(mins => :min))'
            )->execute(['id' => $idUsuario, 'hash' => $tokenHash, 'min' => self::VIGENCIA_MINUTOS]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function esVigente(string $tokenHash): bool
    {
        $st = $this->db->prepare(
            'SELECT 1 FROM password_resets WHERE token_hash = :hash AND usado = FALSE AND expira > NOW()'
        );
        $st->execute(['hash' => $tokenHash]);
        return (bool) $st->fetchColumn();
    }

    // Cambia la contraseña y consume el token en una sola transacción (un solo uso).
    public function restablecer(string $tokenHash, string $nuevoPasswordHash): bool
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                'SELECT id_reset, id_usuario FROM password_resets
                 WHERE token_hash = :hash AND usado = FALSE AND expira > NOW() FOR UPDATE'
            );
            $st->execute(['hash' => $tokenHash]);
            $reset = $st->fetch();
            if (!$reset) {
                $this->db->rollBack();
                return false;
            }
            $this->db->prepare('UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id')
                     ->execute(['hash' => $nuevoPasswordHash, 'id' => $reset['id_usuario']]);
            $this->db->prepare('UPDATE password_resets SET usado = TRUE WHERE id_usuario = :id AND usado = FALSE')
                     ->execute(['id' => $reset['id_usuario']]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}