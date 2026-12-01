<?php
// Consultas de la tabla intercambios (y del seguimiento de envíos en historial).
class Intercambio extends Modelo
{
    // El grupo debe ser del organizador que hace la petición.
    public function grupoDelUsuario(int $idGrupo, int $idUsuario): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM grupos WHERE id_grupo = :g AND id_usuario = :u');
        $st->execute(['g' => $idGrupo, 'u' => $idUsuario]);
        return (bool) $st->fetchColumn();
    }

    public function activoDeGrupo(int $idGrupo): ?array
    {
        $st = $this->db->prepare(
            "SELECT * FROM intercambios WHERE id_grupo = :g AND estado = 'activo' ORDER BY no_intercambio DESC LIMIT 1"
        );
        $st->execute(['g' => $idGrupo]);
        return $st->fetch() ?: null;
    }

    public function reprogramar(int $idIntercambio, string $fechaIso): void
    {
        $st = $this->db->prepare('UPDATE intercambios SET fecha_evento = :f, reprogramado = TRUE WHERE id_intercambio = :i');
        $st->execute(['f' => $fechaIso, 'i' => $idIntercambio]);
    }

    // Pasa a 'finalizado' los sorteos activos cuyo día ya terminó (zona horaria de la app).
    public function finalizarVencidos(): void
    {
        $st = $this->db->prepare(
            "UPDATE intercambios SET estado = 'finalizado'
             WHERE estado = 'activo'
               AND (fecha_evento AT TIME ZONE :tz1)::date < (NOW() AT TIME ZONE :tz2)::date"
        );
        $zona = date_default_timezone_get();
        $st->execute(['tz1' => $zona, 'tz2' => $zona]);
    }

    // Tabla "Seguimiento de envíos" del sorteo activo: envio = 'enviado' | 'pendiente'.
    public function seguimientoEnvios(int $idIntercambio): array
    {
        $st = $this->db->prepare(
            'SELECT p.id_participante, p.nombre, p.correo,
                    CASE WHEN h.correo_enviado THEN \'enviado\' ELSE \'pendiente\' END AS envio
             FROM historial h JOIN participantes p ON p.id_participante = h.id_emisor
             WHERE h.id_intercambio = :i
             ORDER BY p.nombre'
        );
        $st->execute(['i' => $idIntercambio]);
        return $st->fetchAll();
    }

    // Lo que necesita el correo de asignación: quién regala y a quién.
    public function asignacion(int $idIntercambio, int $idEmisor): ?array
    {
        $st = $this->db->prepare(
            'SELECT e.id_participante AS id_emisor, e.nombre AS emisor_nombre, e.correo AS emisor_correo,
                    r.nombre AS receptor_nombre
             FROM historial h
             JOIN participantes e ON e.id_participante = h.id_emisor
             JOIN participantes r ON r.id_participante = h.id_receptor
             WHERE h.id_intercambio = :i AND h.id_emisor = :e'
        );
        $st->execute(['i' => $idIntercambio, 'e' => $idEmisor]);
        return $st->fetch() ?: null;
    }

    public function marcarCorreo(int $idIntercambio, int $idEmisor, bool $enviado): void
    {
        $st = $this->db->prepare(
            'UPDATE historial SET correo_enviado = :ok WHERE id_intercambio = :i AND id_emisor = :e'
        );
        $st->bindValue('ok', $enviado, PDO::PARAM_BOOL);
        $st->bindValue('i', $idIntercambio, PDO::PARAM_INT);
        $st->bindValue('e', $idEmisor, PDO::PARAM_INT);
        $st->execute();
    }
}
