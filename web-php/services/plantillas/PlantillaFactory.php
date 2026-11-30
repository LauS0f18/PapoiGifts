<?php
foreach (['PlantillaBase','PlantillaNavidad','PlantillaHalloween','PlantillaSanValentin','PlantillaNewYear','PlantillaGenerica'] as $_p) {
    require_once __DIR__ . "/$_p.php";
}

// Elige la plantilla de correo según la temática guardada en intercambios.tematica.
// Valores del formulario: navideno, halloween, 14_febrero, ano_nuevo, sin_tema (o null).
class PlantillaFactory
{
    public const TEMATICAS = ['14_febrero', 'navideno', 'halloween', 'ano_nuevo', 'sin_tema'];

    public static function crear(?string $tematica): PlantillaBase
    {
        return match ($tematica) {
            'navideno'   => new PlantillaNavidad(),
            'halloween'  => new PlantillaHalloween(),
            '14_febrero' => new PlantillaSanValentin(),
            'ano_nuevo'  => new PlantillaNewYear(),
            default      => new PlantillaGenerica(),
        };
    }
}
