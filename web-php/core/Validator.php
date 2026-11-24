<?php
// core/Validator.php
// Validaciones de formularios. Acumula los errores por campo.
//
// Ejemplo en un controlador:
//   $v = new Validator($req->todoPost());
//   $v->requerido('nombre')
//     ->correo('correo')
//     ->longitudMin('password', 8)
//     ->coincide('password', 'password_confirmar', 'Las contraseñas no coinciden.');
//   if ($v->falla()) {
//       // mostrar $v->primerError() en la vista
//   }
class Validator
{
    private array $datos;
    private array $errores = [];

    public function __construct(array $datos)
    {
        $this->datos = $datos;
    }

    // Guarda el error solo si el campo aún no tiene uno (se muestra el primero).
    private function error(string $campo, string $mensaje): void
    {
        $this->errores[$campo] ??= $mensaje;
    }

    private function valor(string $campo): string
    {
        $v = $this->datos[$campo] ?? '';
        return is_string($v) ? $v : '';
    }

    public function requerido(string $campo, ?string $mensaje = null): self
    {
        if ($this->valor($campo) === '') {
            $this->error($campo, $mensaje ?? "El campo $campo es obligatorio.");
        }
        return $this;
    }

    public function correo(string $campo, ?string $mensaje = null): self
    {
        $v = $this->valor($campo);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->error($campo, $mensaje ?? 'El correo electrónico no es válido.');
        }
        return $this;
    }

    public function longitudMin(string $campo, int $min, ?string $mensaje = null): self
    {
        $v = $this->valor($campo);
        if ($v !== '' && mb_strlen($v) < $min) {
            $this->error($campo, $mensaje ?? "Debe tener al menos $min caracteres.");
        }
        return $this;
    }

    public function longitudMax(string $campo, int $max, ?string $mensaje = null): self
    {
        if (mb_strlen($this->valor($campo)) > $max) {
            $this->error($campo, $mensaje ?? "No puede tener más de $max caracteres.");
        }
        return $this;
    }

    // Que dos campos sean iguales (por ejemplo, contraseña y su confirmación).
    public function coincide(string $campo, string $otro, ?string $mensaje = null): self
    {
        if ($this->valor($campo) !== $this->valor($otro)) {
            $this->error($campo, $mensaje ?? 'Los valores no coinciden.');
        }
        return $this;
    }

    // Número entero dentro de un rango (por ejemplo, la regla K).
    public function entero(string $campo, ?int $min = null, ?int $max = null, ?string $mensaje = null): self
    {
        $v = $this->valor($campo);
        $ok = filter_var($v, FILTER_VALIDATE_INT) !== false
            && ($min === null || (int)$v >= $min)
            && ($max === null || (int)$v <= $max);
        if (!$ok) {
            $this->error($campo, $mensaje ?? 'El número ingresado no es válido.');
        }
        return $this;
    }

    // Enlace http/https (opcional: si está vacío no marca error).
    public function url(string $campo, ?string $mensaje = null): self
    {
        $v = $this->valor($campo);
        if ($v !== '' && (!filter_var($v, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $v))) {
            $this->error($campo, $mensaje ?? 'El enlace no es válido.');
        }
        return $this;
    }

    // Fecha y hora posterior a este momento (formato de <input type="datetime-local">).
    public function fechaFutura(string $campo, ?string $mensaje = null): self
    {
        $ts = strtotime($this->valor($campo));
        if ($ts === false || $ts <= time()) {
            $this->error($campo, $mensaje ?? 'La fecha debe ser posterior a hoy.');
        }
        return $this;
    }

    public function falla(): bool
    {
        return !empty($this->errores);
    }

    public function errores(): array
    {
        return $this->errores;
    }

    public function primerError(): ?string
    {
        return $this->errores ? reset($this->errores) : null;
    }
}
