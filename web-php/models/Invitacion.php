<?php
// Datos y token del correo de confirmación de participación (columnas token_* de participantes).
class Invitacion extends Modelo
{
    public const VIGENCIA_DIAS = 7;

    // Participante + grupo + sorteo activo (si lo hay). Solo si el grupo es del organizador.
    public function datosParaInvitar(int $idGrupo, int $idParticipante, int $idUsuario): ?array
    {
        $st = $this->db->prepare(
            "SELECT p.id_participante, p.nombre, p.correo, g.nombre_grupo,
                    i.fecha_evento, i.tematica, i.mensaje_personalizado,
                    i.direccion_texto, i.url_ubicacion, i.imagen_tarjeta
             FROM participantes p
             JOIN grupos g ON g.id_grupo = p.id_grupo
             LEFT JOIN intercambios i ON i.id_grupo = g.id_grupo AND i.estado = 'activo'
             WHERE p.id_participante = :p AND g.id_grupo = :g AND g.id_usuario = :u"
        );
        $st->execute(['p' => $idParticipante, 'g' => $idGrupo, 'u' => $idUsuario]);
        return $st->fetch() ?: null;
    }

    // Un token nuevo invalida el anterior (cada participante tiene uno solo).
    public function guardarToken(int $idParticipante, string $token): void
    {
        $st = $this->db->prepare(
            'UPDATE participantes
             SET token_confirmacion = :t, token_expira = NOW() + make_interval(days => :d)
             WHERE id_participante = :p'
        );
        $st->execute(['t' => $token, 'd' => self::VIGENCIA_DIAS, 'p' => $idParticipante]);
    }
}
