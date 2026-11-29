<?php
// Subida de la imagen del correo a Supabase Storage (bucket público).
// Variables de entorno: SUPABASE_URL, SUPABASE_SERVICE_KEY, SUPABASE_BUCKET (por defecto "tarjetas").
class StorageService
{
    public const MAX_BYTES = 5 * 1024 * 1024; // 5 MB
    private const TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    // Sube $_FILES['imagen_tarjeta'] y devuelve la ruta dentro del bucket (se guarda en la BD).
    // Lanza InvalidArgumentException con un mensaje listo para mostrar al usuario.
    public function subirImagen(array $archivo): string
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(
                in_array($archivo['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'La imagen pesa más de 5 MB.'
                    : 'No se pudo recibir la imagen. Intenta de nuevo.'
            );
        }
        if (!is_uploaded_file($archivo['tmp_name']) || $archivo['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException('La imagen pesa más de 5 MB.');
        }

        // El tipo se detecta por el contenido, no por lo que diga el navegador.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset(self::TIPOS[$mime])) {
            throw new InvalidArgumentException('La imagen debe ser JPG, PNG o WebP.');
        }

        $ruta = 'intercambios/' . bin2hex(random_bytes(16)) . '.' . self::TIPOS[$mime];
        $this->subir($ruta, file_get_contents($archivo['tmp_name']), $mime);
        return $ruta;
    }

    // URL pública para usarla en el correo; '' si no hay imagen o falta SUPABASE_URL.
    public static function urlPublica(?string $ruta): string
    {
        $base = rtrim((string) getenv('SUPABASE_URL'), '/');
        if (!$ruta || $base === '') {
            return '';
        }
        return $base . '/storage/v1/object/public/' . self::bucket() . '/' . $ruta;
    }

    // Se usa para limpiar la imagen si falla el guardado en la BD.
    public function eliminar(string $ruta): void
    {
        $this->peticion('DELETE', '/storage/v1/object/' . self::bucket() . '/' . $ruta, null, null);
    }

    private function subir(string $ruta, string $contenido, string $mime): void
    {
        [$codigo, $respuesta] = $this->peticion('POST', '/storage/v1/object/' . self::bucket() . '/' . $ruta, $contenido, $mime);
        if ($codigo < 200 || $codigo >= 300) {
            error_log("StorageService: Supabase respondió $codigo al subir $ruta: $respuesta");
            throw new RuntimeException('No se pudo guardar la imagen. Intenta de nuevo.');
        }
    }

    private function peticion(string $metodo, string $ruta, ?string $cuerpo, ?string $mime): array
    {
        $base  = rtrim((string) getenv('SUPABASE_URL'), '/');
        $llave = (string) getenv('SUPABASE_SERVICE_KEY');
        if ($base === '' || $llave === '') {
            error_log('StorageService: faltan SUPABASE_URL o SUPABASE_SERVICE_KEY.');
            throw new RuntimeException('El almacenamiento de imágenes no está configurado.');
        }

        $cabeceras = ['Authorization: Bearer ' . $llave, 'apikey: ' . $llave];
        if ($mime) {
            $cabeceras[] = 'Content-Type: ' . $mime;
        }
        $ch = curl_init($base . $ruta);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => $cabeceras,
        ]);
        if ($cuerpo !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $cuerpo);
        }
        $respuesta = curl_exec($ch);
        $codigo    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($respuesta === false) {
            throw new RuntimeException('No se pudo conectar con el almacenamiento de imágenes.');
        }
        return [$codigo, (string) $respuesta];
    }

    private static function bucket(): string
    {
        return getenv('SUPABASE_BUCKET') ?: 'tarjetas';
    }
}
