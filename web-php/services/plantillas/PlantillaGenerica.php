<?php
// Correo de temática: Sin temática
class PlantillaGenerica extends PlantillaBase
{
    protected function tema(): array
    {
        return [
            'banner'           => 'generico.png',
            'color'            => '#C5522D',
            'fondo'            => '#FAF6F3',
            'saludo'           => 'Hola',
            'frase_asignacion' => 'Ya se realizó el sorteo y tienes a quién sorprender.',
        ];
    }
}
