<?php
// Orquesta el sorteo: valida la regla K, sortea y guarda todo en una sola transacción
// (intercambio, asistencia e historial). No envía correos: devuelve lo necesario para hacerlo.
class SorteoService
{
    // Valor del formulario => texto que se guarda en intercambios.tematica
    public const TEMATICAS = [
        '14_febrero' => '14 de febrero',
        'navideno'   => 'Navidad',
        'halloween'  => 'Halloween',
        'ano_nuevo'  => 'Año nuevo',
        'sin_tema'   => null,
    ];

    // Texto para mostrar. Si el valor no está en la lista (datos viejos), se muestra tal cual.
    public static function nombreTematica(?string $t): ?string
    {
        return $t === null ? null : (self::TEMATICAS[$t] ?? $t);
    }

    // Valor más alto que puede tener K: el menor entre los sorteos ya hechos y (confirmados - 2).
    // Sin historial solo se permite 0.
    public static function kMaximo(int $sorteosPrevios, int $confirmados): int
    {
        return max(0, min($sorteosPrevios, $confirmados - 2));
    }

    // ¿Se puede sortear con estos participantes y esta K? (para el aviso previo en pantalla)
    // Devuelve viable, codigo, motivo, afectados y k_max (sin las opciones internas).
    public function validar(int $idGrupo, array $idsElegidos, int $k): array
    {
        $confirmados = (new Grupo())->confirmados($idGrupo, $idsElegidos);
        $r = $this->evaluar($idGrupo, $confirmados, $k);
        unset($r['opciones']);
        return $r;
    }

    // Revisa mínimo de participantes, rango de K y factibilidad. Incluye k_max y las opciones.
    private function evaluar(int $idGrupo, array $confirmados, int $k): array
    {
        $historial = new Historial();
        $kMax = self::kMaximo($historial->totalEdiciones($idGrupo), count($confirmados));
        $validador = new ValidadorK();

        // El mínimo de participantes se avisa primero
        if (count($confirmados) >= ValidadorK::MINIMO && $k > $kMax) {
            $motivo = $kMax === 0
                ? 'Todavía no hay sorteos anteriores en este grupo, así que K solo puede ser 0.'
                : "Con los sorteos anteriores y los participantes elegidos, K puede ser como máximo $kMax.";
            return [
                'viable' => false,
                'codigo' => 'k_fuera_de_rango',
                'motivo' => $motivo,
                'afectados' => [],
                'opciones' => [],
                'k_max' => $kMax
            ];
        }

        $r = $validador->validar($this->nombres($confirmados), $historial->paresDelGrupo($idGrupo), $k);
        $r['k_max'] = $kMax;
        return $r;
    }

    // Hace el sorteo y lo guarda.
    // $datos: fecha_evento ('Y-m-d H:i:sP'), tematica (texto|null), mensaje_personalizado,
    //         direccion_texto, url_ubicacion, imagen_tarjeta (nombre de archivo|null).
    // Devuelve ['ok' => true, 'id_intercambio' => int, 'envios' => [...]]
    //       o ['ok' => false, 'codigo' => string, 'error' => string].
    // 'envios' trae quién regala a quién para mandar los correos: NUNCA se manda al navegador.
    public function realizar(int $idGrupo, int $idUsuario, array $idsElegidos, int $k, array $datos): array
    {
        $modeloGrupo = new Grupo();
        $grupo = $modeloGrupo->buscar($idGrupo, $idUsuario);
        if ($grupo === null) {
            return $this->error('no_encontrado', 'Grupo no encontrado.');
        }

        $confirmados = $modeloGrupo->confirmados($idGrupo, $idsElegidos);
        $historial   = new Historial();

        $validacion = $this->evaluar($idGrupo, $confirmados, $k);
        if (!$validacion['viable']) {
            return $this->error($validacion['codigo'], $validacion['motivo']);
        }

        $asignaciones = (new AlgoritmoSorteo())->sortear($validacion['opciones']);
        if ($asignaciones === null) {
            return $this->error('sin_reparto', 'No se encontró un reparto. Intenta de nuevo o baja el valor de K.');
        }

        $db = Conexion::obtener();   // misma conexión que usan los modelos
        $db->beginTransaction();
        try {
            // Bloquea el grupo: dos sorteos al mismo tiempo se atienden uno tras otro
            $db->prepare('SELECT id_grupo FROM grupos WHERE id_grupo = :grupo FOR UPDATE')
                ->execute(['grupo' => $idGrupo]);

            // Los sorteos cuyo día ya pasó se dan por terminados (misma regla que en el dashboard)
            (new Intercambio())->finalizarVencidos();

            $stmt = $db->prepare("SELECT 1 FROM intercambios WHERE id_grupo = :grupo AND estado = 'activo'");
            $stmt->execute(['grupo' => $idGrupo]);
            if ($stmt->fetchColumn()) {
                $db->rollBack();
                return $this->error('bloqueado', 'Este grupo ya tiene un sorteo activo.');
            }

            $idIntercambio = $this->crearIntercambio($db, $idGrupo, $historial->siguienteNumero($idGrupo), $k, $datos);

            $stmt = $db->prepare('INSERT INTO asistencia (id_intercambio, id_participante) VALUES (:intercambio, :participante)');
            foreach (array_keys($confirmados) as $idParticipante) {
                $stmt->execute(['intercambio' => $idIntercambio, 'participante' => $idParticipante]);
            }

            $historial->guardar($idIntercambio, $asignaciones);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        $envios = [];
        foreach ($asignaciones as $emisor => $receptor) {
            $envios[] = [
                'id_emisor' => $emisor,
                'nombre'    => $confirmados[$emisor]['nombre'],
                'correo'    => $confirmados[$emisor]['correo'],
                'receptor'  => $confirmados[$receptor]['nombre'],
            ];
        }
        return ['ok' => true, 'id_intercambio' => $idIntercambio, 'envios' => $envios];
    }

    // TODO: mover a models/Intercambio.php cuando Montserrat lo tenga.
    private function crearIntercambio(PDO $db, int $idGrupo, int $numero, int $k, array $datos): int
    {
        $stmt = $db->prepare(
            "INSERT INTO intercambios
                (id_grupo, no_intercambio, fecha_evento, regla_k, tematica,
                 mensaje_personalizado, direccion_texto, url_ubicacion, imagen_tarjeta, estado)
             VALUES (:grupo, :numero, :fecha, :k, :tematica, :mensaje, :direccion, :url, :imagen, 'activo')
             RETURNING id_intercambio"
        );
        $stmt->execute([
            'grupo'     => $idGrupo,
            'numero'    => $numero,
            'fecha'     => $datos['fecha_evento'],
            'k'         => $k,
            'tematica'  => $datos['tematica'] ?? null,
            'mensaje'   => $datos['mensaje_personalizado'] ?? null,
            'direccion' => $datos['direccion_texto'] ?? null,
            'url'       => $datos['url_ubicacion'] ?? null,
            'imagen'    => $datos['imagen_tarjeta'] ?? null,
        ]);
        return (int)$stmt->fetchColumn();
    }

    // [id => ['nombre' => ..., 'correo' => ...]] -> [id => nombre]
    private function nombres(array $confirmados): array
    {
        return array_map(fn($c) => $c['nombre'], $confirmados);
    }

    private function error(string $codigo, string $mensaje): array
    {
        return ['ok' => false, 'codigo' => $codigo, 'error' => $mensaje];
    }
}
