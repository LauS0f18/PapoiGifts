<?php
// Correo de temática: Año nuevo
class PlantillaNewYear extends PlantillaBase
{
    protected function tema(): array
    {
        return [
            'emoji'            => '🎆',
            'banner'           => 'new_year.png',
            'color'            => '#8E44AD',
            'fondo'            => '#EDE7F6',
            'saludo'           => '¡Feliz año nuevo,',
            'frase_asignacion' => 'Para empezar el año con el pie derecho, ya sabes a quién le toca tu regalo.',
        ];
    }
}
