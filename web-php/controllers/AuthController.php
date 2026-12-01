<?php
// Registro, login, logout y recuperación de contraseña.
class AuthController extends Controller
{
    private const PASSWORD_MIN = 8;
    private const PASSWORD_MAX = 72; // bcrypt ignora lo que pase de 72 bytes

    private Usuario $usuarios;
    private PasswordReset $resets;

    public function __construct()
    {
        $this->usuarios = new Usuario();
        $this->resets   = new PasswordReset();
    }

    // ---------------------------------------------------------------- vistas (GET)

    public function inicio(): void
    {
        $this->redirigir(Session::estaAutenticado() ? '/grupos' : '/login');
    }

    // GET /login: una sola pantalla con iniciar sesión y registro (las pestañas deslizan, sin cambiar de ruta).
    public function mostrarLogin(): void
    {
        $this->redirigirSiHaySesion();
        $this->vista('auth/acceso', ['csrf_token' => Session::tokenCsrf(), 'modo' => 'login']);
    }

    // GET /registro (enlaces viejos): abre /login directamente en la pestaña de registro.
    public function mostrarRegistro(): void
    {
        $this->redirigirSiHaySesion();
        $this->redirigir('/login#registro');
    }

    public function mostrarRecuperar(): void
    {
        $this->redirigirSiHaySesion();
        $this->vista('auth/recuperar', ['csrf_token' => Session::tokenCsrf()]);
    }

    // GET /restablecer-password/{token}
    public function mostrarRestablecer(string $token): void
    {
        $this->vista('auth/restablecer', [
            'csrf_token'     => Session::tokenCsrf(),
            'token'          => $token,
            'token_invalido' => !$this->resets->esVigente(PasswordReset::hashToken($token)),
        ]);
    }

    // ---------------------------------------------------------------- acciones (POST)

    // POST /login: inicia sesión; con accion=registro (la pestaña "Registrarse") crea la cuenta.
    public function login(): void
    {
        if (($_POST['accion'] ?? '') === 'registro') {
            $this->registro();
            return;
        }

        $correo   = $this->normalizarCorreo($_POST['correo'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $fallo    = fn(string $e) => $this->vista('auth/acceso', [
            'csrf_token' => Session::tokenCsrf(),
            'modo' => 'login',
            'error' => $e,
            'correo' => $correo,
        ]);

        if (!$this->csrfValido()) {
            $fallo('Tu sesión expiró. Intenta de nuevo.');
            return;
        }
        if ($correo === '' || $password === '') {
            $fallo('Escribe tu correo y tu contraseña.');
            return;
        }

        $usuario = $this->usuarios->buscarPorCorreo($correo);

        // Si el correo no existe se verifica contra un hash falso para que el tiempo de
        // respuesta no delate qué correos están registrados.
        $hash = $usuario['password_hash'] ?? password_hash('relleno', PASSWORD_DEFAULT);
        if (!password_verify($password, $hash) || !$usuario) {
            $fallo('Correo o contraseña incorrectos.');
            return;
        }

        if (!$usuario['correo_verificado']) {
            $this->enviarVerificacion((int) $usuario['id_usuario'], $usuario['nombre'], $usuario['correo']);
            $fallo('Aún no confirmas tu correo. Revisa tu bandeja (y spam): te enviamos un enlace. Si no llega, espera 2 minutos e inicia sesión de nuevo.');
            return;
        }

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->usuarios->actualizarPassword((int) $usuario['id_usuario'], password_hash($password, PASSWORD_DEFAULT));
        }

        $this->iniciarSesion((int) $usuario['id_usuario'], $usuario['nombre'], $usuario['correo']);
        $this->redirigir('/grupos');
    }

    private function registro(): void
    {
        $nombre   = trim((string) ($_POST['nombre'] ?? ''));
        $correo   = $this->normalizarCorreo($_POST['correo'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $fallo    = fn(string $e) => $this->vista('auth/acceso', [
            'csrf_token' => Session::tokenCsrf(),
            'modo' => 'registro',
            'error' => $e,
            'nombre' => $nombre,
            'correo' => $correo,
        ]);

        if (!$this->csrfValido()) {
            $fallo('Tu sesión expiró. Intenta de nuevo.');
            return;
        }
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $fallo('El nombre es obligatorio (máximo 100 caracteres).');
            return;
        }
        if (!$this->correoValido($correo)) {
            $fallo('Escribe un correo electrónico válido.');
            return;
        }
        if ($error = $this->errorPassword($password)) {
            $fallo($error);
            return;
        }

        $id = $this->usuarios->crear($nombre, $correo, password_hash($password, PASSWORD_DEFAULT));
        if ($id === null) {
            $fallo('Ese correo ya está registrado. Inicia sesión.');
            return;
        }

        $this->enviarVerificacion($id, $nombre, $correo);
        $this->vista('auth/acceso', [
            'csrf_token' => Session::tokenCsrf(),
            'modo' => 'login',
            'correo' => $correo,
            'mensaje' => 'Te enviamos un correo para confirmar tu cuenta. Ábrelo y después inicia sesión.',
        ]);
    }

    // POST /recuperar-password
    public function recuperar(): void
    {
        $correo = $this->normalizarCorreo($_POST['correo'] ?? '');
        $vista  = fn(array $extra) => $this->vista('auth/recuperar', ['csrf_token' => Session::tokenCsrf(), 'correo' => $correo] + $extra);

        if (!$this->csrfValido()) {
            $vista(['error' => 'Tu sesión expiró. Intenta de nuevo.']);
            return;
        }
        if (!$this->correoValido($correo)) {
            $vista(['error' => 'Escribe un correo electrónico válido.']);
            return;
        }

        $usuario = $this->usuarios->buscarPorCorreo($correo);
        if ($usuario) {
            $token = bin2hex(random_bytes(32)); // 64 caracteres; solo viaja por correo
            $this->resets->crear((int) $usuario['id_usuario'], PasswordReset::hashToken($token));

            $base   = rtrim((string) getenv('APP_URL'), '/') ?: $this->urlBase();
            $enlace = "$base/restablecer-password/$token";
            if (!(new MailService())->enviar($usuario['correo'], $usuario['nombre'], 'Restablece tu contraseña - PapoiGift', $this->htmlRecuperacion($usuario['nombre'], $enlace))) {
                error_log("AuthController: no se pudo enviar el correo de recuperación a {$usuario['correo']}");
            }
        }

        // Misma respuesta exista o no el correo, para no revelar quién tiene cuenta.
        $vista(['mensaje' => 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.']);
    }

    // POST /restablecer-password/{token}
    public function restablecer(string $token): void
    {
        $password  = (string) ($_POST['password'] ?? '');
        $confirmar = (string) ($_POST['password_confirmar'] ?? '');
        $fallo     = fn(string $e) => $this->vista('auth/restablecer', [
            'csrf_token' => Session::tokenCsrf(),
            'token' => $token,
            'token_invalido' => false,
            'error' => $e,
        ]);

        if (!$this->csrfValido()) {
            $fallo('Tu sesión expiró. Intenta de nuevo.');
            return;
        }
        if ($error = $this->errorPassword($password)) {
            $fallo($error);
            return;
        }
        if ($password !== $confirmar) {
            $fallo('Las contraseñas no coinciden.');
            return;
        }

        $ok = $this->resets->restablecer(PasswordReset::hashToken($token), password_hash($password, PASSWORD_DEFAULT));
        if (!$ok) {
            $this->vista('auth/restablecer', ['csrf_token' => Session::tokenCsrf(), 'token' => $token, 'token_invalido' => true]);
            return;
        }

        $this->vista('auth/restablecer', [
            'csrf_token' => Session::tokenCsrf(),
            'token' => $token,
            'token_invalido' => false,
            'exito' => 'Contraseña actualizada. Ya puedes iniciar sesión.',
        ]);
    }

    public function logout(): void
    {
        Session::logout();
        $this->redirigir('/login');
    }

    // GET /verificar/{token}
    public function verificar(string $token): void
    {
        $datos = ['csrf_token' => Session::tokenCsrf(), 'modo' => 'login'];
        if ($this->usuarios->verificarCorreo(PasswordReset::hashToken($token))) {
            $datos['mensaje'] = 'Correo confirmado. Ya puedes iniciar sesión.';
        } else {
            $datos['error'] = 'El enlace no es válido o ya venció. Inicia sesión para recibir uno nuevo.';
        }
        $this->vista('auth/acceso', $datos);
    }

    // Genera el token, lo guarda y envía el correo con el enlace /verificar/{token}.
    private function enviarVerificacion(int $id, string $nombre, string $correo): bool
    {
        $token = bin2hex(random_bytes(32));
        if (!$this->usuarios->guardarTokenVerificacion($id, PasswordReset::hashToken($token))) {
            return false; // ya se envió uno hace menos de 2 minutos
        }
        $base = rtrim((string) getenv('APP_URL'), '/') ?: $this->urlBase();

        require_once BASE_PATH . '/services/plantillas/PlantillaFactory.php';
        $plantilla = PlantillaFactory::crear(null); // plantilla genérica
        $datos     = ['nombre' => $nombre, 'enlace_confirmacion' => "$base/verificar/$token"];

        $ok = (new MailService())->enviar($correo, $nombre, $plantilla->asuntoVerificacion(), $plantilla->htmlVerificacion($datos));
        if (!$ok) {
            error_log("AuthController: no se pudo enviar la verificación a $correo");
        }
        return $ok;
    }

    // ---------------------------------------------------------------- cuenta (menú del usuario, responden JSON)

    // POST /cuenta/credenciales: cambia el correo y/o la contraseña. Exige la contraseña actual.
    public function cambiarCredenciales(): void
    {
        $id = $this->idUsuarioJson();
        if ($id === null) {
            return;
        }
        if (!$this->csrfValido()) {
            $this->json(['ok' => false, 'error' => 'Tu sesión expiró. Recarga la página e intenta de nuevo.'], 419);
            return;
        }

        $usuario = $this->usuarios->buscarConHashPorId($id);
        if (!$usuario) {
            Session::logout();
            $this->json(['ok' => false, 'error' => 'La cuenta ya no existe.', 'redirigir' => '/login'], 401);
            return;
        }

        $actual    = (string) ($_POST['password_actual'] ?? '');
        $nueva     = (string) ($_POST['password_nueva'] ?? '');
        $confirmar = (string) ($_POST['password_confirmar'] ?? '');
        $correo    = $this->normalizarCorreo($_POST['correo'] ?? '');
        $error     = fn(string $e, int $codigo = 422) => $this->json(['ok' => false, 'error' => $e], $codigo);

        // Primero la contraseña actual: así nadie con una sesión ajena puede sondear qué correos existen.
        if ($actual === '' || !password_verify($actual, $usuario['password_hash'])) {
            $error('La contraseña actual no es correcta.');
            return;
        }

        if ($correo === '') {
            $correo = $usuario['correo']; // campo vacío = no cambiar el correo
        }
        $cambiaCorreo = $correo !== $usuario['correo'];
        $cambiaPass   = $nueva !== '';

        if (!$this->correoValido($correo)) {
            $error('Escribe un correo electrónico válido.');
            return;
        }
        if ($cambiaPass) {
            if ($mensaje = $this->errorPassword($nueva)) {
                $error($mensaje);
                return;
            }
            if ($nueva !== $confirmar) {
                $error('Las contraseñas nuevas no coinciden.');
                return;
            }
            if ($nueva === $actual) {
                $error('La contraseña nueva debe ser distinta a la actual.');
                return;
            }
        }
        if (!$cambiaCorreo && !$cambiaPass) {
            $error('No hay cambios que guardar.');
            return;
        }

        $hash = $cambiaPass ? password_hash($nueva, PASSWORD_DEFAULT) : null;
        if (!$this->usuarios->actualizarCredenciales($id, $correo, $hash)) {
            $error('Ese correo ya está registrado en otra cuenta.', 409);
            return;
        }

        $_SESSION['correo'] = $correo;
        if ($cambiaPass) {
            session_regenerate_id(true); // la contraseña cambió: se renueva el identificador de sesión
        }

        $this->json(['ok' => true, 'mensaje' => 'Credenciales actualizadas.', 'correo' => $correo]);
    }

    // POST /cuenta/eliminar: borra la cuenta y todos sus datos. Exige la contraseña y la casilla de confirmación.
    public function eliminarCuenta(): void
    {
        $id = $this->idUsuarioJson();
        if ($id === null) {
            return;
        }
        if (!$this->csrfValido()) {
            $this->json(['ok' => false, 'error' => 'Tu sesión expiró. Recarga la página e intenta de nuevo.'], 419);
            return;
        }

        $usuario = $this->usuarios->buscarConHashPorId($id);
        if (!$usuario) {
            Session::logout();
            $this->json(['ok' => true, 'redirigir' => '/login']);
            return;
        }
        if (($_POST['confirmar'] ?? '') !== '1') {
            $this->json(['ok' => false, 'error' => 'Marca la casilla para confirmar que quieres eliminar tu cuenta.'], 422);
            return;
        }
        $actual = (string) ($_POST['password_actual'] ?? '');
        if ($actual === '' || !password_verify($actual, $usuario['password_hash'])) {
            $this->json(['ok' => false, 'error' => 'La contraseña no es correcta.'], 422);
            return;
        }

        $this->usuarios->eliminar($id);
        Session::logout();
        $this->json(['ok' => true, 'redirigir' => '/login']);
    }

    // ---------------------------------------------------------------- auxiliares

    // Session::login solo guarda el id; el nombre y el correo los usa navbar.php.
    private function iniciarSesion(int $id, string $nombre, string $correo): void
    {
        Session::login($id);
        $_SESSION['nombre'] = $nombre;
        $_SESSION['correo'] = $correo;
    }

    // Para los endpoints JSON: devuelve el id del usuario o responde 401 y devuelve null.
    private function idUsuarioJson(): ?int
    {
        if (!Session::estaAutenticado()) {
            $this->json(['ok' => false, 'error' => 'Tu sesión expiró. Inicia sesión de nuevo.', 'redirigir' => '/login'], 401);
            return null;
        }
        return (int) $_SESSION['id_usuario'];
    }

    private function htmlRecuperacion(string $nombre, string $enlace): string
    {
        $n   = htmlspecialchars($nombre);
        $e   = htmlspecialchars($enlace);
        $min = PasswordReset::VIGENCIA_MINUTOS;
        return "<p>Hola $n,</p>
<p>Recibimos una solicitud para restablecer tu contraseña de PapoiGift.</p>
<p><a href=\"$e\">Crear una contraseña nueva</a></p>
<p>El enlace funciona una sola vez y vence en $min minutos. Si no lo pediste tú, ignora este correo.</p>";
    }

    private function csrfValido(): bool
    {
        return Session::validarCsrf($_POST['csrf_token'] ?? null);
    }

    private function redirigirSiHaySesion(): void
    {
        if (Session::estaAutenticado()) {
            $this->redirigir('/grupos');
        }
    }

    // Los correos se guardan en minúsculas: el UNIQUE de PostgreSQL distingue mayúsculas.
    private function normalizarCorreo(string $correo): string
    {
        return mb_strtolower(trim($correo));
    }

    private function correoValido(string $correo): bool
    {
        return mb_strlen($correo) <= 150 && filter_var($correo, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function errorPassword(string $password): ?string
    {
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            return 'La contraseña debe tener al menos ' . self::PASSWORD_MIN . ' caracteres.';
        }
        if (strlen($password) > self::PASSWORD_MAX) {
            return 'La contraseña no puede pasar de ' . self::PASSWORD_MAX . ' caracteres.';
        }
        return null;
    }

    private function urlBase(): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
}
