<?php
// models/Historial.php
// Historial de sorteos: guarda las asignaciones de cada edicion y las consulta
// Las asignaciones de una edición activa NUNCA se devuelven (no llegan al navegador)
class Historial extends Modelo
{
    private const MESES = [
        1 => 'enero',
        2 => 'febrero',
        3 => 'marzo',
        4 => 'abril',
        5 => 'mayo',
        6 => 'junio',
        7 => 'julio',
        8 => 'agosto',
        9 => 'septiembre',
        10 => 'octubre',
        11 => 'noviembre',
        12 => 'diciembre',
    ];

    // Número que le toca al siguiente sorteo del grupo: 1, 2, 3...
    public function siguienteNumero(int $idGrupo): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(MAX(no_intercambio), 0) + 1 FROM intercambios WHERE id_grupo = :grupo'
        );
        $stmt->execute(['grupo' => $idGrupo]);
        return (int)$stmt->fetchColumn();
    }

    // Cuántos sorteos se han hecho en el grupo (activos y finalizados). Sirve para el máximo de K.
    public function totalEdiciones(int $idGrupo): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM intercambios WHERE id_grupo = :grupo');
        $stmt->execute(['grupo' => $idGrupo]);
        return (int)$stmt->fetchColumn();
    }

    // Cuantas veces cada persona le ha regalado a cada otra, en todas las ediciones del grupo
    // Devuelve [['emisor' => int, 'receptor' => int, 'veces' => int], ...]. Lo usa ValidadorK
    public function paresDelGrupo(int $idGrupo): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.id_emisor, h.id_receptor, COUNT(*) AS veces
             FROM historial h
             JOIN intercambios i ON i.id_intercambio = h.id_intercambio
             WHERE i.id_grupo = :grupo
             GROUP BY h.id_emisor, h.id_receptor'
        );
        $stmt->execute(['grupo' => $idGrupo]);

        $pares = [];
        foreach ($stmt->fetchAll() as $f) {
            $pares[] = [
                'emisor'   => (int)$f['id_emisor'],
                'receptor' => (int)$f['id_receptor'],
                'veces'    => (int)$f['veces'],
            ];
        }
        return $pares;
    }

    // Guarda las asignaciones de un intercambio. $asignaciones: [idEmisor => idReceptor]
    // No abre transacción: la abre quien lo llama (SorteoService) para guardar todo junto
    public function guardar(int $idIntercambio, array $asignaciones): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO historial (id_intercambio, id_emisor, id_receptor)
             VALUES (:intercambio, :emisor, :receptor)'
        );
        foreach ($asignaciones as $emisor => $receptor) {
            $stmt->execute([
                'intercambio' => $idIntercambio,
                'emisor'      => (int)$emisor,
                'receptor'    => (int)$receptor,
            ]);
        }
    }

    // Ediciones del grupo para la pestaña Historial, de la más reciente a la más antigua.
    // Cada una: id_intercambio, tematica|null, fecha_texto, regla_k, num_participantes,
    //           bloqueada (bool), asignaciones (['emisor' => nombre, 'receptor' => nombre][]).
    // Si bloqueada es true, asignaciones va vacío: ni siquiera se consultan.
    public function ediciones(int $idGrupo): array
    {
        $stmt = $this->db->prepare(
            "SELECT i.id_intercambio, i.tematica, i.fecha_evento,
                    COALESCE(i.regla_k, 0) AS regla_k,
                                        (i.estado = 'activo') AS bloqueada,
                    (SELECT COUNT(*) FROM historial h
                      WHERE h.id_intercambio = i.id_intercambio) AS num_participantes
             FROM intercambios i
             WHERE i.id_grupo = :grupo
             ORDER BY i.no_intercambio DESC"
        );
        $stmt->execute(['grupo' => $idGrupo]);

        $ediciones = [];
        $abiertas  = [];   // ids cuyas asignaciones si se pueden mostrar
        foreach ($stmt->fetchAll() as $f) {
            $id = (int)$f['id_intercambio'];
            $bloqueada = (bool)$f['bloqueada'];
            $ediciones[$id] = [
                'id_intercambio'    => $id,
                'tematica' => $f['tematica'],
                'fecha_texto' => $this->fechaTexto($f['fecha_evento']),
                'regla_k' => (int)$f['regla_k'],
                'num_participantes' => (int)$f['num_participantes'],
                'bloqueada' => $bloqueada,
                'asignaciones' => [],
            ];
            if (!$bloqueada) {
                $abiertas[] = $id;
            }
        }

        if ($abiertas) {
            $marcas = implode(',', array_fill(0, count($abiertas), '?'));
            $stmt = $this->db->prepare(
                "SELECT h.id_intercambio, pe.nombre AS emisor, pr.nombre AS receptor
                 FROM historial h
                 JOIN participantes pe ON pe.id_participante = h.id_emisor
                 JOIN participantes pr ON pr.id_participante = h.id_receptor
                 WHERE h.id_intercambio IN ($marcas)
                 ORDER BY h.id_intercambio, pe.nombre"
            );
            $stmt->execute($abiertas);
            foreach ($stmt->fetchAll() as $f) {
                $ediciones[(int)$f['id_intercambio']]['asignaciones'][] = [
                    'emisor'   => $f['emisor'],
                    'receptor' => $f['receptor'],
                ];
            }
        }

        return array_values($ediciones);
    }

    // "2026-12-24 19:00:00+00" -> "24 de diciembre de 2026" (zona horaria de la app).
    private function fechaTexto(string $fecha): string
    {
        $d = (new DateTime($fecha))->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $d->format('j') . ' de ' . self::MESES[(int)$d->format('n')] . ' de ' . $d->format('Y');
    }
}
