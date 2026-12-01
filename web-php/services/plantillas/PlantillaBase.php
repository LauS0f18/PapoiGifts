<?php
// Estructura común de los correos. Cada temática solo define sus colores, banner y textos en tema().
//
// Datos que reciben htmlInvitacion() y htmlAsignacion() (todos opcionales salvo nombre y nombre_grupo):
//   nombre, nombre_grupo, fecha_texto, hora_texto, direccion_texto, url_ubicacion,
//   mensaje, imagen_url, enlace_confirmacion (invitación), receptor (asignación)
abstract class PlantillaBase
{
    // Logo del encabezado (archivo dentro de public/img/).
    // Cuando se suba el logo blanco: cambiar LOGO_ARCHIVO por su nombre y LOGO_SOBRE_BLANCO a false.
    private const LOGO_ARCHIVO     = 'logo_horizontal_blanco.png';
    private const LOGO_SOBRE_BLANCO = false;

    // Colores comunes (paleta de la app). Los colores de cada temática se definen en tema().
    private const TEXTO_PRINCIPAL   = '#3D1A10';
    private const TEXTO_SECUNDARIO  = '#7C4D3E';
    private const BOTON_PRIMARIO    = '#C5522D';
    private const BORDE_SUTIL       = '#F1C3A4';

    /**
     * @return array{banner:string, color:string, fondo:string, saludo:string, frase_asignacion:string}
     */
    abstract protected function tema(): array;

    public function asuntoInvitacion(array $d): string
    {
        return 'Confirma tu participación en ' . ($d['nombre_grupo'] ?? 'tu grupo');
    }

    public function asuntoAsignacion(array $d): string
    {
        $grupo = $d['nombre_grupo'] ?? 'tu grupo';
        return !empty($d['reprogramado'])
            ? 'La fecha cambió: ' . $grupo
            : 'Ya tienes a quién sorprender en ' . $grupo;
    }

    // Correo de confirmación de participación (lleva el botón con el enlace con token).
    public function htmlInvitacion(array $d): string
    {
        $t = $this->tema();
        $contenido = '<p style="margin:0 0 14px;font-size:18px;">' . $this->e($t['saludo']) . ' <strong>' . $this->e($d['nombre'] ?? '') . '</strong>,</p>'
            . '<p style="margin:0 0 14px;font-size:18px;">Te invitaron al grupo <strong>' . $this->e($d['nombre_grupo'] ?? '') . '</strong>. '
            . 'Confirma tu participación para entrar al sorteo.</p>'
            . $this->bloqueEvento($d)
            . $this->boton($d['enlace_confirmacion'] ?? '', 'Confirmar participación', self::BOTON_PRIMARIO)
            . '<p style="margin:18px 0 0;font-size:14px;color:' . self::TEXTO_SECUNDARIO . ';">No necesitas crear una cuenta. Si no esperabas este correo, ignóralo.</p>';
        return $this->marco($d, $contenido);
    }

    // Correo con el resultado del sorteo (a quién le toca regalar).
    public function htmlAsignacion(array $d): string
    {
        $t = $this->tema();
        $contenido = '<p style="margin:0 0 14px;font-size:18px;">' . $this->e($t['saludo']) . ' <strong>' . $this->e($d['nombre'] ?? '') . '</strong>,</p>'
            . '<p style="margin:0 0 14px;font-size:18px;">' . $this->e($t['frase_asignacion']) . '</p>'
            . '<div style="margin:18px 0;padding:18px;text-align:center;background:#ffffff;border:2px dashed ' . $t['color'] . ';border-radius:12px;">'
            . '<div style="font-size:15px;color:' . self::TEXTO_SECUNDARIO . ';">Tu amigo secreto es</div>'
            // El nombre del amigo secreto conserva su tamaño (26px).
            . '<div style="font-size:26px;font-weight:bold;color:' . $t['color'] . ';">' . $this->e($d['receptor'] ?? '') . '</div></div>'
            . '<p style="margin:0 0 14px;font-size:16px;color:' . self::TEXTO_SECUNDARIO . ';">Grupo: <strong>' . $this->e($d['nombre_grupo'] ?? '') . '</strong>. Guarda el secreto.</p>'
            . $this->bloqueEvento($d);
        return $this->marco($d, $contenido);
    }

    public function asuntoVerificacion(): string
    {
        return 'Confirma tu correo en PapoiGift';
    }

    // Correo para confirmar la cuenta de un organizador nuevo.
    public function htmlVerificacion(array $d): string
    {
        $t = $this->tema();
        $contenido = '<p style="margin:0 0 14px;font-size:18px;">' . $this->e($t['saludo']) . ' <strong>' . $this->e($d['nombre'] ?? '') . '</strong>,</p>'
            . '<p style="margin:0 0 14px;font-size:18px;">Gracias por registrarte en PapoiGift. Confirma tu correo para activar tu cuenta.</p>'
            . $this->boton($d['enlace_confirmacion'] ?? '', 'Confirmar mi correo', self::BOTON_PRIMARIO)
            . '<p style="margin:18px 0 0;font-size:14px;color:' . self::TEXTO_SECUNDARIO . ';">El enlace vence en 24 horas. Si no creaste esta cuenta, ignora este correo.</p>';
        return $this->marco($d, $contenido);
    }

    // ------------------------------------------------------------------ piezas de HTML

    private function marco(array $d, string $contenido): string
    {
        $t = $this->tema();

        // La imagen que sube el organizador va al final del correo.
        $imagen = $this->urlSegura($d['imagen_url'] ?? '');
        $imgHtml = $imagen !== ''
            ? '<div style="margin:24px 0 0;text-align:center;"><img src="' . $this->e($imagen) . '" alt="" width="504" data-imagen-tarjeta '
            . 'style="display:block;width:100%;max-width:504px;height:auto;border-radius:12px;margin:0 auto;border:0;"></div>'
            : '';

        $mensaje = trim((string) ($d['mensaje'] ?? ''));
        $msgHtml = $mensaje !== ''
            ? '<p style="margin:20px 0 0;padding:14px 16px;background:#ffffff;border:1px solid ' . self::BORDE_SUTIL . ';border-top:3px solid ' . $t['color'] . ';border-radius:10px;'
            . 'font-style:italic;font-size:17px;text-align:center;">' . nl2br($this->e($mensaje)) . '</p>'
            : '';

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;padding:0;background:' . $t['fondo'] . ';font-family:Arial,Helvetica,sans-serif;color:' . self::TEXTO_PRINCIPAL . ';">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $t['fondo'] . ';padding:24px 12px;"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;">'
            . '<tr><td style="background:' . $t['color'] . ';padding:20px;text-align:center;">' . $this->logo() . '</td></tr>'
            . '<tr><td style="padding:18px 28px 0;text-align:center;">' . $this->banner() . '</td></tr>'
            . '<tr><td style="padding:12px 28px 26px;text-align:center;">' . $contenido . $msgHtml . $imgHtml . '</td></tr>'
            . '<tr><td style="padding:14px;text-align:center;font-size:13px;color:' . self::TEXTO_SECUNDARIO . ';">Enviado con PapoiGift</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    // Logo horizontal en el encabezado, en lugar del texto "PapoiGift".
    // Los correos necesitan una URL absoluta y pública: en producción sale de APP_URL.
    private function logo(): string
    {
        $img = '<img src="' . $this->e(CorreoService::urlBase() . '/img/' . self::LOGO_ARCHIVO) . '" alt="PapoiGift" width="180" '
            . 'style="display:block;width:180px;max-width:100%;height:auto;margin:0 auto;border:0;">';
        if (!self::LOGO_SOBRE_BLANCO) {
            return $img;
        }
        // Provisional: el logo actual es oscuro, así que va sobre una cajita blanca para que se lea.
        return '<table role="presentation" cellpadding="0" cellspacing="0" align="center"><tr>'
            . '<td style="background:#ffffff;border-radius:12px;padding:10px 18px;">' . $img . '</td></tr></table>';
    }

    // Banner decorativo de la temática (public/img/correos/).
    private function banner(): string
    {
        $archivo = $this->tema()['banner'] ?? '';
        if ($archivo === '') {
            return '';
        }
        return '<img src="' . $this->e(CorreoService::urlBase() . '/img/correos/' . $archivo) . '" alt="" width="504" '
            . 'style="display:block;width:100%;max-width:504px;height:auto;margin:0 auto;border:0;">';
    }

    // Fecha y lugar: se dejan alineados a la izquierda (el resto del correo va centrado).
    private function bloqueEvento(array $d): string
    {
        $t = $this->tema();
        $filas = '';
        if (!empty($d['fecha_texto'])) {
            $hora = !empty($d['hora_texto']) ? ' · ' . $this->e($d['hora_texto']) : '';
            $filas .= '<div style="margin-bottom:6px;"><strong>Fecha:</strong> ' . $this->e($d['fecha_texto']) . $hora . '</div>';
        }
        if (!empty($d['direccion_texto'])) {
            $filas .= '<div style="margin-bottom:6px;"><strong>Lugar:</strong> ' . $this->e($d['direccion_texto']) . '</div>';
        }
        $mapa = $this->urlSegura($d['url_ubicacion'] ?? '');
        if ($mapa !== '') {
            $filas .= '<div><a href="' . $this->e($mapa) . '" style="color:' . $t['color'] . ';">Ver ubicación en el mapa</a></div>';
        }
        return $filas === ''
            ? ''
            : '<div style="margin:16px 0;padding:14px 16px;background:#ffffff;border:1px solid ' . self::BORDE_SUTIL . ';border-radius:10px;font-size:17px;text-align:left;">' . $filas . '</div>';
    }

    private function boton(string $enlace, string $texto, string $color): string
    {
        $url = $this->urlSegura($enlace);
        if ($url === '') {
            return '';
        }
        return '<p style="margin:22px 0 0;text-align:center;"><a href="' . $this->e($url) . '" '
            . 'style="display:inline-block;padding:14px 30px;background:' . $color . ';color:#ffffff;text-decoration:none;border-radius:999px;font-weight:bold;font-size:17px;">'
            . $this->e($texto) . '</a></p>';
    }

    // Solo se aceptan enlaces http(s) o el marcador de la vista previa; nada de javascript: ni data:.
    private function urlSegura(string $url): string
    {
        $url = trim($url);
        if ($url === '#preview-imagen') {
            return $url;
        }
        return preg_match('#^https?://#i', $url) === 1 ? $url : '';
    }

    protected function e(?string $texto): string
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }
}
