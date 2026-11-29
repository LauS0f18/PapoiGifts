<?php
// ¿Se puede hacer el sorteo con esta regla K? No toca la base de datos: recibe los datos ya leídos.

// Regla K (K = 0 la desactiva):
//   K = 1  nadie le regala a quien ya le regaló antes.
//   K = N  se permite repetir mientras esa pareja lleve menos de N veces en todo el historial.
class ValidadorK
{
    public const MINIMO = 3;   // incluye al anfitrión

    // Opciones de cada persona: [emisor => [receptores permitidos]].
    // $participantes: [id_participante => nombre], solo confirmados.
    // $pares: lo que devuelve Historial::paresDelGrupo().
    public function opciones(array $participantes, array $pares, int $k): array
    {
        $veces = [];
        foreach ($pares as $p) {
            $veces[$p['emisor']][$p['receptor']] = $p['veces'];
        }

        $ids = array_map('intval', array_keys($participantes));
        $opciones = [];
        foreach ($ids as $emisor) {
            $opciones[$emisor] = [];
            foreach ($ids as $receptor) {
                if ($emisor === $receptor) {
                    continue;                                   // nadie se regala a sí mismo
                }
                if ($k > 0 && ($veces[$emisor][$receptor] ?? 0) >= $k) {
                    continue;                                   // ya lo repitió las veces permitidas
                }
                $opciones[$emisor][] = $receptor;
            }
        }
        return $opciones;
    }

    // Devuelve:
    //   viable (bool), codigo ('minimo'|'sin_opciones'|'una_opcion'|'sin_reparto'|null),
    //   motivo (string|null, listo para mostrar), afectados (nombres), opciones (para el algoritmo).
    public function validar(array $participantes, array $pares, int $k): array
    {
        $total = count($participantes);
        if ($total < self::MINIMO) {
            return $this->falla('minimo', "Se necesitan al menos " . self::MINIMO
                . " participantes confirmados (ahora hay $total).");
        }

        $opciones = $this->opciones($participantes, $pares, $k);

        $sinOpciones = [];
        $unaOpcion   = [];
        foreach ($opciones as $id => $lista) {
            if (count($lista) === 0) {
                $sinOpciones[] = $participantes[$id];
            } elseif ($k > 0 && count($lista) === 1) {
                $unaOpcion[] = $participantes[$id];
            }
        }

        if ($sinOpciones) {
            return $this->falla('sin_opciones',
                "Con K = $k, " . $this->nombres($sinOpciones) . " ya no tiene a quién regalarle sin repetir.",
                $sinOpciones);
        }
        // Con una sola opción el resultado de esa persona se podría deducir del historial: no sería un sorteo.
        if ($unaOpcion) {
            return $this->falla('una_opcion',
                "Con K = $k, " . $this->nombres($unaOpcion) . " solo tendría una opción posible, "
                . "así que su resultado no sería un sorteo.", $unaOpcion);
        }
        if (!$this->hayReparto($opciones)) {
            return $this->falla('sin_reparto',
                "Con K = $k no existe un reparto en el que todos den y reciban un regalo. "
                . "Baja el valor de K o usa 0.");
        }

        return ['viable' => true, 'codigo' => null, 'motivo' => null, 'afectados' => [], 'opciones' => $opciones];
    }

    // ¿Existe un reparto completo? (emparejamiento perfecto, método de caminos aumentantes)
    private function hayReparto(array $opciones): bool
    {
        $dueno = [];   // receptor => emisor que lo tiene por ahora
        foreach (array_keys($opciones) as $emisor) {
            $visto = [];
            if (!$this->colocar($emisor, $opciones, $dueno, $visto)) {
                return false;
            }
        }
        return true;
    }

    private function colocar(int $emisor, array $opciones, array &$dueno, array &$visto): bool
    {
        foreach ($opciones[$emisor] as $receptor) {
            if (isset($visto[$receptor])) {
                continue;
            }
            $visto[$receptor] = true;
            if (!isset($dueno[$receptor]) || $this->colocar($dueno[$receptor], $opciones, $dueno, $visto)) {
                $dueno[$receptor] = $emisor;
                return true;
            }
        }
        return false;
    }

    private function falla(string $codigo, string $motivo, array $afectados = []): array
    {
        return ['viable' => false, 'codigo' => $codigo, 'motivo' => $motivo, 'afectados' => $afectados, 'opciones' => []];
    }

    // "Ana", "Ana y Luis", "Ana, Luis y 2 más"
    private function nombres(array $lista): string
    {
        if (count($lista) === 1) {
            return $lista[0];
        }
        if (count($lista) === 2) {
            return $lista[0] . ' y ' . $lista[1];
        }
        return $lista[0] . ', ' . $lista[1] . ' y ' . (count($lista) - 2) . ' más';
    }
}