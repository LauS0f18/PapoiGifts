<?php
// services/AlgoritmoSorteo.php
// Hace el sorteo: a cada persona le asigna un receptor distinto, dentro de sus opciones.
//
// Dos estrategias, en este orden:
//   1) Backtracking aleatorio con pocos pasos: casi siempre resuelve al instante y reparte al azar.
//   2) Si se atora (grupos grandes con muchas restricciones), un emparejamiento con orden aleatorio
//      que SIEMPRE encuentra un reparto cuando existe uno (lo garantiza ValidadorK).
class AlgoritmoSorteo
{
    private const INTENTOS  = 20;    // reinicios del backtracking, cada uno con otro orden aleatorio
    private const MAX_PASOS = 400;   // tope de pasos por intento

    // $opciones: [emisor => [receptores permitidos]] (lo arma ValidadorK::opciones).
    // Devuelve [emisor => receptor] o null si no existe ningún reparto.
    public function sortear(array $opciones): ?array
    {
        for ($i = 0; $i < self::INTENTOS; $i++) {
            $pasos = 0;
            $resultado = $this->buscar($opciones, [], [], $pasos);
            if ($resultado !== null) {
                return $resultado;
            }
        }
        return $this->emparejar($opciones);
    }

    // --- Estrategia 1: backtracking aleatorio ---------------------------------------------------

    private function buscar(array $opciones, array $asignacion, array $usados, int &$pasos): ?array
    {
        if (++$pasos > self::MAX_PASOS) {
            return null;
        }

        $pendientes = array_diff(array_keys($opciones), array_keys($asignacion));
        if (!$pendientes) {
            return $asignacion;                       // todos tienen receptor
        }

        // La persona con menos receptores libres va primero (si alguna se queda sin ninguno, se retrocede).
        $elegido = null;
        $libres  = null;
        foreach ($this->mezclar($pendientes) as $emisor) {
            $disponibles = array_values(array_filter(
                $opciones[$emisor],
                fn($r) => !isset($usados[$r])
            ));
            if (!$disponibles) {
                return null;
            }
            if ($libres === null || count($disponibles) < count($libres)) {
                $elegido = $emisor;
                $libres  = $disponibles;
            }
        }

        foreach ($this->mezclar($libres) as $receptor) {
            $resultado = $this->buscar(
                $opciones,
                $asignacion + [$elegido => $receptor],
                $usados + [$receptor => true],
                $pasos
            );
            if ($resultado !== null) {
                return $resultado;
            }
        }
        return null;
    }

    // --- Estrategia 2: emparejamiento con orden aleatorio (caminos aumentantes) -----------------

    private function emparejar(array $opciones): ?array
    {
        $mezcladas = array_map(fn($lista) => $this->mezclar($lista), $opciones);

        $dueno = [];   // receptor => emisor
        foreach ($this->mezclar(array_keys($opciones)) as $emisor) {
            $visto = [];
            if (!$this->colocar($emisor, $mezcladas, $dueno, $visto)) {
                return null;                          // no existe reparto completo
            }
        }

        $resultado = [];
        foreach ($dueno as $receptor => $emisor) {
            $resultado[$emisor] = $receptor;
        }
        return $resultado;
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

    // Mezcla con random_int (Fisher-Yates), más impredecible que shuffle().
    private function mezclar(array $lista): array
    {
        $lista = array_values($lista);
        for ($i = count($lista) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$lista[$i], $lista[$j]] = [$lista[$j], $lista[$i]];
        }
        return $lista;
    }
}