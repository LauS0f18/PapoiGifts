<?php
// Estructura común de los correos. Cada temática solo define sus colores y textos en tema().
//
// Datos que reciben htmlInvitacion() y htmlAsignacion() (todos opcionales salvo nombre y nombre_grupo):
//   nombre, nombre_grupo, fecha_texto, hora_texto, direccion_texto, url_ubicacion,
//   mensaje, imagen_url, enlace_confirmacion (invitación), receptor (asignación)
abstract class PlantillaBase
{
    /**
     * @return array{emoji:string, banner:string, color:string, fondo:string, saludo:string, frase_asignacion:string}
     */
    abstract protected function tema(): array;

    public function asuntoInvitacion(array $d): string
    {
        return $this->tema()['emoji'] . ' Confirma tu participación en ' . ($d['nombre_grupo'] ?? 'tu grupo');
    }

    public function asuntoAsignacion(array $d): string
    {
        return $this->tema()['emoji'] . ' Ya tienes a quién sorprender en ' . ($d['nombre_grupo'] ?? 'tu grupo');
    }

    // Correo de confirmación de participación (lleva el botón con el enlace con token).
    public function htmlInvitacion(array $d): string
    {
        $t = $this->tema();
        $contenido = '<p style="margin:0 0 12px;font-size:16px;">' . $this->e($t['saludo']) . ' <strong>' . $this->e($d['nombre'] ?? '') . '</strong>,</p>'
            . '<p style="margin:0 0 12px;font-size:16px;">Te invitaron al grupo <strong>' . $this->e($d['nombre_grupo'] ?? '') . '</strong>. '
            . 'Confirma tu participación para entrar al sorteo.</p>'
            . $this->bloqueEvento($d)
            . $this->boton($d['enlace_confirmacion'] ?? '', 'Confirmar participación', $t['color'])
            . '<p style="margin:16px 0 0;font-size:13px;color:#777;">No necesitas crear una cuenta. Si no esperabas este correo, ignóralo.</p>';
        return $this->marco($d, $contenido);
    }

    // Correo con el resultado del sorteo (a quién le toca regalar).
    public function htmlAsignacion(array $d): string
    {
        $t = $this->tema();
        $contenido = '<p style="margin:0 0 12px;font-size:16px;">' . $this->e($t['saludo']) . ' <strong>' . $this->e($d['nombre'] ?? '') . '</strong>,</p>'
            . '<p style="margin:0 0 12px;font-size:16px;">' . $this->e($t['frase_asignacion']) . '</p>'
            . '<div style="margin:18px 0;padding:18px;text-align:center;background:#ffffff;border:2px dashed ' . $t['color'] . ';border-radius:12px;">'
            . '<div style="font-size:13px;color:#777;">Tu amigo secreto es</div>'
            . '<div style="font-size:26px;font-weight:bold;color:' . $t['color'] . ';">' . $this->e($d['receptor'] ?? '') . '</div></div>'
            . '<p style="margin:0 0 12px;font-size:14px;color:#555;">Grupo: <strong>' . $this->e($d['nombre_grupo'] ?? '') . '</strong>. Guarda el secreto 🤫</p>'
            . $this->bloqueEvento($d);
        return $this->marco($d, $contenido);
    }

    // ------------------------------------------------------------------ piezas de HTML

    private function marco(array $d, string $contenido): string
    {
        $t = $this->tema();
        $imagen = $this->urlSegura($d['imagen_url'] ?? '');
        $imgHtml = $imagen !== ''
            ? '<img src="' . $this->e($imagen) . '" alt="" width="520" data-imagen-tarjeta style="display:block;width:100%;max-width:520px;height:auto;border-radius:12px;margin:0 0 18px;">'
            : '';
        $mensaje = trim((string) ($d['mensaje'] ?? ''));
        $msgHtml = $mensaje !== ''
            ? '<p style="margin:18px 0 0;padding:12px 14px;background:#ffffff;border-left:4px solid ' . $t['color'] . ';font-style:italic;font-size:15px;">'
              . nl2br($this->e($mensaje)) . '</p>'
            : '';

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;padding:0;background:' . $t['fondo'] . ';font-family:Arial,Helvetica,sans-serif;color:#333;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $t['fondo'] . ';padding:24px 12px;"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fffdfa;border-radius:16px;overflow:hidden;">'
            . '<tr><td style="background:' . $t['color'] . ';padding:22px;text-align:center;color:#ffffff;">'
            . '<div style="font-size:34px;line-height:1;">' . $t['emoji'] . '</div>'
            . '<div style="font-size:22px;font-weight:bold;margin-top:6px;">PapoiGift</div></td></tr>'
            . '<tr><td style="padding:18px 28px 0;text-align:center;">' . $this->banner() . '</td></tr>'
            . '<tr><td style="padding:12px 28px 26px;">' . $imgHtml . $contenido . $msgHtml . '</td></tr>'
            . '<tr><td style="padding:14px;text-align:center;font-size:12px;color:#999;">Enviado con PapoiGift</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    // Banner decorativo de la temática (public/img/correos/). Los correos necesitan una URL absoluta y pública:
    // en producción sale de APP_URL; en local solo se ve en la vista previa, no en el correo real.
    private function banner(): string
    {
        $archivo = $this->tema()['banner'] ?? '';
        if ($archivo === '') {
            return '';
        }
        return '<img src="' . $this->e(CorreoService::urlBase() . '/img/correos/' . $archivo) . '" alt="" width="504" '
            . 'style="display:block;width:100%;max-width:504px;height:auto;margin:0 auto;border:0;">';
    }

    private function bloqueEvento(array $d): string
    {
        $t = $this->tema();
        $filas = '';
        if (!empty($d['fecha_texto'])) {
            $hora = !empty($d['hora_texto']) ? ' · ' . $this->e($d['hora_texto']) : '';
            $filas .= '<div style="margin-bottom:6px;"><strong>📅 Fecha:</strong> ' . $this->e($d['fecha_texto']) . $hora . '</div>';
        }
        if (!empty($d['direccion_texto'])) {
            $filas .= '<div style="margin-bottom:6px;"><strong>📍 Lugar:</strong> ' . $this->e($d['direccion_texto']) . '</div>';
        }
        $mapa = $this->urlSegura($d['url_ubicacion'] ?? '');
        if ($mapa !== '') {
            $filas .= '<div><a href="' . $this->e($mapa) . '" style="color:' . $t['color'] . ';">Ver ubicación en el mapa</a></div>';
        }
        return $filas === ''
            ? ''
            : '<div style="margin:16px 0;padding:14px 16px;background:#ffffff;border-radius:10px;font-size:15px;">' . $filas . '</div>';
    }

    private function boton(string $enlace, string $texto, string $color): string
    {
        $url = $this->urlSegura($enlace);
        if ($url === '') {
            return '';
        }
        return '<p style="margin:22px 0 0;text-align:center;"><a href="' . $this->e($url) . '" '
            . 'style="display:inline-block;padding:13px 28px;background:' . $color . ';color:#ffffff;text-decoration:none;border-radius:999px;font-weight:bold;font-size:16px;">'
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
