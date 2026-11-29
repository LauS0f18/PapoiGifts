// Registro: validación en tiempo real. El servidor vuelve a validar todo.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[data-form="registro"]');
    if (!form) return;

    const nombre = form.querySelector('#reg_nombre');
    const correo = form.querySelector('#reg_correo');
    const password = form.querySelector('#reg_password');
    const hint = form.querySelector('.input-hint');
    const boton = form.querySelector('button[type="submit"]');
    const MIN = 8;

    function mostrarError(texto) {
        let caja = form.querySelector('.alert-error');
        if (!caja) {
            caja = document.createElement('div');
            caja.className = 'alert-error';
            caja.setAttribute('role', 'alert');
            form.insertBefore(caja, form.querySelector('.input-group'));
        }
        caja.textContent = texto;
    }

    // Avisa cuántos caracteres faltan mientras escribe.
    password.addEventListener('input', () => {
        if (!hint) return;
        const faltan = MIN - password.value.length;
        hint.textContent = faltan > 0
            ? `Te faltan ${faltan} caracter${faltan === 1 ? '' : 'es'}.`
            : 'Contraseña con longitud válida.';
    });

    form.addEventListener('submit', (e) => {
        nombre.value = nombre.value.trim();
        correo.value = correo.value.trim().toLowerCase();

        let error = null;
        let campo = null;
        if (!nombre.value) { error = 'El nombre es obligatorio.'; campo = nombre; }
        else if (!correo.checkValidity() || !correo.value) { error = 'Escribe un correo electrónico válido.'; campo = correo; }
        else if (password.value.length < MIN) { error = `La contraseña debe tener al menos ${MIN} caracteres.`; campo = password; }

        if (error) {
            e.preventDefault();
            mostrarError(error);
            campo.focus();
            return;
        }

        boton.disabled = true;
        boton.textContent = 'Creando cuenta...';
    });
});