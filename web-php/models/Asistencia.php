<?php
// Lista de asistencia de cada intercambio (tabla asistencia).
class Asistencia extends Modelo
{
    // De los ids marcados en el formulario, deja solo los que pertenecen al grupo,
    // están activos y ya confirmaron su participación.
    public function confirmadosDelGrupo(int $idGrupo, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
        if (!$ids) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->db->prepare(
            "SELECT id_participante FROM participantes
             WHERE id_grupo = ? AND activo = TRUE AND correo_confirmado = TRUE
               AND id_participante IN ($marcas)"
        );
        $st->execute([$idGrupo, ...$ids]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    // Registra a todos los participantes activos del grupo: asiste = TRUE solo para los elegidos.
    // Se llama dentro de la transacción de Intercambio::crear().
    public function registrarLista(int $idIntercambio, int $idGrupo, array $idsAsisten): void
    {
        $lista = '{' . implode(',', array_map('intval', $idsAsisten)) . '}';
        $st = $this->db->prepare(
            'INSERT INTO asistencia (id_intercambio, id_participante, asiste)
             SELECT :intercambio, p.id_participante, (p.id_participante = ANY (CAST(:lista AS int[])))
             FROM participantes p
             WHERE p.id_grupo = :grupo AND p.activo = TRUE'
        );
        $st->execute(['intercambio' => $idIntercambio, 'lista' => $lista, 'grupo' => $idGrupo]);
    }

    // Participantes que asisten a un intercambio (los que entran al sorteo).
    public function asistentes(int $idIntercambio): array
    {
        $st = $this->db->prepare(
            'SELECT p.id_participante, p.nombre, p.correo
             FROM asistencia a JOIN participantes p ON p.id_participante = a.id_participante
             WHERE a.id_intercambio = :i AND a.asiste = TRUE
             ORDER BY p.nombre'
        );
        $st->execute(['i' => $idIntercambio]);
        return $st->fetchAll();
    }
}
