<?php
// Envío de correos con la API transaccional de Brevo.
// Variables de entorno: BREVO_API_KEY, MAIL_FROM, MAIL_FROM_NAME.
class MailService
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    // Devuelve true si Brevo aceptó el correo. Nunca lanza excepciones: los errores van a error_log.
    public function enviar(string $correo, string $nombre, string $asunto, string $html): bool
    {
        $apiKey = getenv('BREVO_API_KEY');
        $from   = getenv('MAIL_FROM');
        if (!$apiKey || !$from) {
            error_log('MailService: faltan BREVO_API_KEY o MAIL_FROM en el entorno.');
            return false;
        }

        $cuerpo = json_encode([
            'sender'      => ['name' => getenv('MAIL_FROM_NAME') ?: 'PapoiGift', 'email' => $from],
            'to'          => [['email' => $correo, 'name' => $nombre]],
            'subject'     => $asunto,
            'htmlContent' => $html,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $cuerpo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . $apiKey,
            ],
        ]);
        $respuesta = curl_exec($ch);
        $codigo    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errorCurl = curl_error($ch);
        curl_close($ch);

        if ($respuesta === false) {
            error_log("MailService: fallo de red al enviar a $correo: $errorCurl");
            return false;
        }
        if ($codigo < 200 || $codigo >= 300) {
            error_log("MailService: Brevo respondió $codigo al enviar a $correo: $respuesta");
            return false;
        }
        return true;
    }
}
