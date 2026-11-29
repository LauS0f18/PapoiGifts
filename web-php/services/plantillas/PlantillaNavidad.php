<?php
// Correo de temática: Navidad
class PlantillaNavidad extends PlantillaBase
{
    protected function tema(): array
    {
        return [
            'emoji'            => '🎄',
            'banner'           => 'navidad.png',
            'color'            => '#C0392B',
            'fondo'            => '#F3E7DF',
            'saludo'           => '¡Felices fiestas,',
            'frase_asignacion' => 'Ya salió el sorteo navideño y a ti te tocó sorprender a alguien muy especial.',
        ];
    }
}
