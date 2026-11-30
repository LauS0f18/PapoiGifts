<?php
// Fechas en español y zona horaria de la app (APP_TIMEZONE, por defecto America/Mexico_City).
class FormatoFecha
{
    private const MESES = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
                           'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    private const DIAS  = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public static function zona(): DateTimeZone
    {
        return new DateTimeZone(getenv('APP_TIMEZONE') ?: 'America/Mexico_City');
    }

    // Valor de <input type="datetime-local"> ("2026-12-14T17:00") -> fecha, o null si es inválido.
    public static function desdeFormulario(string $valor): ?DateTimeImmutable
    {
        $f = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', trim($valor), self::zona());
        $errores = DateTimeImmutable::getLastErrors();
        if ($f === false || ($errores && ($errores['warning_count'] || $errores['error_count']))) {
            return null;
        }
        return $f;
    }

    // Valor TIMESTAMPTZ que devuelve PostgreSQL -> fecha en la zona de la app.
    public static function desdeBD(string $valor): DateTimeImmutable
    {
        return (new DateTimeImmutable($valor))->setTimezone(self::zona());
    }

    // "24 de diciembre de 2026"
    public static function texto(DateTimeInterface $f): string
    {
        return $f->format('j') . ' de ' . self::MESES[(int) $f->format('n')] . ' de ' . $f->format('Y');
    }

    // "Sábado, 21 de noviembre de 2026"
    public static function textoConDia(DateTimeInterface $f): string
    {
        return self::DIAS[(int) $f->format('N')] . ', ' . self::texto($f);
    }

    // "19:00"
    public static function hora(DateTimeInterface $f): string
    {
        return $f->format('H:i');
    }
}
