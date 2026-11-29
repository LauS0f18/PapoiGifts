<?php
// Correo de temática: 14 de febrero
class PlantillaSanValentin extends PlantillaBase
{
    protected function tema(): array
    {
        return [
            'emoji'            => '💝',
            'banner'           => '14_febrero.png',
            'color'            => '#D6336C',
            'fondo'            => '#FCE8EF',
            'saludo'           => 'Con cariño, hola',
            'frase_asignacion' => 'Ya se hizo el sorteo del 14 de febrero y tienes a quién llenar de detalles.',
        ];
    }
}
