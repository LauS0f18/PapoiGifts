<?php
// Correo de temática: Sin temática
class PlantillaGenerica extends PlantillaBase
{
    protected function tema(): array
    {
        return [
            'emoji'            => '🎁',
            'banner'           => 'generico.png',
            'color'            => '#2E86C1',
            'fondo'            => '#E8F1F8',
            'saludo'           => 'Hola',
            'frase_asignacion' => 'Ya se realizó el sorteo y tienes a quién sorprender.',
        ];
    }
}
