<?php
class Conexion
{
    private static ?PDO $instancia = null;

    private function __construct() {}
    private function __clone() {}

    public static function obtener(): PDO
    {
        if (self::$instancia === null) {
            $url = getenv('DATABASE_URL');
            if (!$url) {
                throw new RuntimeException('Falta DATABASE_URL en el entorno.');
            }
            $p = parse_url($url);
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s;sslmode=require',
                $p['host'],
                $p['port'] ?? 5432,
                ltrim($p['path'] ?? '/postgres', '/')
            );
            self::$instancia = new PDO($dsn, urldecode($p['user'] ?? ''), urldecode($p['pass'] ?? ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instancia;
    }
}