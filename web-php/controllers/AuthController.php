<?php
// Registro, login, logout y recuperación de contraseña.
class AuthController extends Controller
{
    public function inicio(): void
    {
        $this->redirigir(Session::estaAutenticado() ? '/grupos' : '/login');
    }

    public function mostrarLogin(): void
    {
        $this->vista('auth/login', ['csrf_token' => Session::tokenCsrf()]);
    }

    public function mostrarRegistro(): void
    {
        $this->vista('auth/registro', ['csrf_token' => Session::tokenCsrf()]);
    }

    public function mostrarRecuperar(): void
    {
        $this->vista('auth/recuperar', ['csrf_token' => Session::tokenCsrf()]);
    }

    // TODO: validar, consultar Usuario y crear sesión.
    public function login(): void
    {
        $this->vista('auth/login', [
            'csrf_token' => Session::tokenCsrf(),
            'error'      => 'Inicio de sesión aún no implementado.',
            'correo'     => $_POST['correo'] ?? '',
        ]);
    }

    public function registro(): void
    {
        $this->vista('auth/registro', [
            'csrf_token' => Session::tokenCsrf(),
            'error'      => 'Registro aún no implementado.',
            'nombre'     => $_POST['nombre'] ?? '',
            'correo'     => $_POST['correo'] ?? '',
        ]);
    }

    public function recuperar(): void
    {
        $this->vista('auth/recuperar', [
            'csrf_token' => Session::tokenCsrf(),
            'mensaje'    => 'Recuperación aún no implementada.',
            'correo'     => $_POST['correo'] ?? '',
        ]);
    }

    public function logout(): void
    {
        Session::logout();
        $this->redirigir('/login');
    }
}