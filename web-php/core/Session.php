<?php
// Manejo de sesión, autenticación y token CSRF.
class Session
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function login(int $idUsuario): void
    {
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = $idUsuario;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function estaAutenticado(): bool
    {
        return isset($_SESSION['id_usuario']);
    }

    public static function tokenCsrf(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function validarCsrf(?string $token): bool
    {
        return $token !== null && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
}