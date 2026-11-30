<?php
// Correo de temática: Halloween
class PlantillaHalloween extends PlantillaBase
{
    protected function tema(): array
    {
        return [
            'emoji'            => '🎃',
            'banner'           => 'halloween.png',
            'color'            => '#E67E22',
            'fondo'            => '#2B2233',
            'saludo'           => '¡Buu! Hola,',
            'frase_asignacion' => 'Los espíritus ya eligieron: tienes una misión secreta y espeluznante.',
        ];
    }
}
