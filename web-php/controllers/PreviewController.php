<?php
// TEMPORAL: solo para ver las vistas con datos falsos. Borrar al implementar la lógica.
class PreviewController extends Controller
{
    private function sesionFalsa(): void
    {
        $_SESSION['id_usuario'] = 1;
        $_SESSION['nombre'] = 'Ana García';
    }

    private function participantes(): array
    {
        return [
            ['id_participante' => 1, 'nombre' => 'Christian Landeros', 'correo' => 'chris@gmail.com', 'estado' => 'confirmado'],
            ['id_participante' => 2, 'nombre' => 'Sofia Ornelas',      'correo' => 'sofi@gmail.com',  'estado' => 'pendiente'],
        ];
    }

    private function ediciones(bool $conActual): array
    {
        $ed = [[
            'id_intercambio' => 1, 'tematica' => 'Navideño', 'fecha_texto' => '24 de diciembre de 2025',
            'regla_k' => 1, 'num_participantes' => 2, 'bloqueada' => false,
            'asignaciones' => [
                ['emisor' => 'Christian Landeros', 'receptor' => 'Sofia Ornelas'],
                ['emisor' => 'Sofia Ornelas',      'receptor' => 'Christian Landeros'],
            ],
        ]];
        if ($conActual) {
            array_unshift($ed, [
                'id_intercambio' => 2, 'tematica' => 'Navideño', 'fecha_texto' => '24 de diciembre de 2026',
                'regla_k' => 1, 'num_participantes' => 2, 'bloqueada' => true, 'asignaciones' => [],
            ]);
        }
        return $ed;
    }

    // /preview/grupo  -> grupo SIN sorteo (pestaña "Nuevo sorteo")
    public function grupo(): void
    {
        $this->sesionFalsa();
        $this->vista('dashboard/grupo', [
            'grupo' => ['id_grupo' => 1, 'nombre_grupo' => 'Navidad Trabajo', 'tematica' => null, 'estado' => 'sin_sorteo'],
            'participantes' => $this->participantes(),
            'ediciones' => isset($_GET['vacio']) ? [] : $this->ediciones(false),
            'csrf_token' => Session::tokenCsrf(),
        ]);
    }

    // /preview/grupo-activo -> grupo CON sorteo en curso (pestaña "Sorteo activo")
    public function grupoActivo(): void
    {
        $this->sesionFalsa();
        $this->vista('dashboard/grupo', [
            'grupo' => ['id_grupo' => 1, 'nombre_grupo' => 'Navidad Trabajo', 'tematica' => 'Navideño', 'estado' => 'en_curso'],
            'participantes' => $this->participantes(),
            'intercambio' => ['fecha_texto' => '24 de diciembre de 2026', 'hora_texto' => '19:00'],
            'seguimiento' => [
                ['id_participante' => 1, 'nombre' => 'Christian Landeros', 'correo' => 'chris@gmail.com', 'envio' => 'enviado'],
                ['id_participante' => 2, 'nombre' => 'Sofia Ornelas',      'correo' => 'sofi@gmail.com',  'envio' => 'pendiente'],
            ],
            'ediciones' => $this->ediciones(true),
            'csrf_token' => Session::tokenCsrf(),
        ]);
    }

    // /preview/confirmar
    public function confirmar(): void
    {
        $this->vista('publico/confirmar', [
            'nombre_participante' => 'Rogelio', 'nombre_grupo' => 'Cena entre gordis',
            'fecha_texto' => 'Sábado, 21 de noviembre de 2026', 'hora_texto' => '19:00 h',
            'token' => 'abc123', 'csrf_token' => Session::tokenCsrf(), 'error' => null,
        ]);
    }

    // /preview/confirmado
    public function confirmado(): void
    {
        $this->vista('publico/confirmado', [
            'nombre_grupo' => 'Cena entre gordis',
            'fecha_texto' => 'Sábado, 21 de noviembre de 2026', 'hora_texto' => '19:00 h',
        ]);
    }
}