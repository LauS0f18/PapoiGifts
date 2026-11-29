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

    /**
     * Crea el intercambio (estado 'activo') y su lista de asistencia en una sola transacción.
     * $d: fecha_evento (ISO 8601), regla_k, tematica|null, mensaje_personalizado|null,
     *     direccion_texto|null, url_ubicacion|null, imagen_tarjeta|null (ruta en Storage).
     * Lanza DomainException si el grupo ya tiene un intercambio activo.
     */
    public function crear(int $idGrupo, array $d, array $idsAsisten): int
    {
        $this->db->beginTransaction();
        try {
            // Bloquea el grupo para que dos peticiones simultáneas no creen dos intercambios activos.
            $this->db->prepare('SELECT id_grupo FROM grupos WHERE id_grupo = :g FOR UPDATE')->execute(['g' => $idGrupo]);

            $st = $this->db->prepare("SELECT 1 FROM intercambios WHERE id_grupo = :g AND estado = 'activo'");
            $st->execute(['g' => $idGrupo]);
            if ($st->fetchColumn()) {
                throw new DomainException('Este grupo ya tiene un sorteo activo.');
            }

            $st = $this->db->prepare('SELECT COALESCE(MAX(no_intercambio), 0) + 1 FROM intercambios WHERE id_grupo = :g');
            $st->execute(['g' => $idGrupo]);
            $numero = (int) $st->fetchColumn();

            $st = $this->db->prepare(
                "INSERT INTO intercambios
                    (id_grupo, no_intercambio, fecha_evento, regla_k, tematica, mensaje_personalizado,
                     direccion_texto, url_ubicacion, imagen_tarjeta, estado)
                 VALUES (:g, :no, :fecha, :k, :tema, :msg, :dir, :url, :img, 'activo')
                 RETURNING id_intercambio"
            );
            $st->execute([
                'g'     => $idGrupo,
                'no'    => $numero,
                'fecha' => $d['fecha_evento'],
                'k'     => $d['regla_k'],
                'tema'  => $d['tematica'],
                'msg'   => $d['mensaje_personalizado'],
                'dir'   => $d['direccion_texto'],
                'url'   => $d['url_ubicacion'],
                'img'   => $d['imagen_tarjeta'],
            ]);
            $idIntercambio = (int) $st->fetchColumn();

            (new Asistencia())->registrarLista($idIntercambio, $idGrupo, $idsAsisten);

            $this->db->commit();
            return $idIntercambio;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function reprogramar(int $idIntercambio, string $fechaIso): void
    {
        $st = $this->db->prepare('UPDATE intercambios SET fecha_evento = :f WHERE id_intercambio = :i');
        $st->execute(['f' => $fechaIso, 'i' => $idIntercambio]);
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
