// Login: validación rápida en el navegador. El servidor vuelve a validar todo.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[data-form="login"]');
    if (!form) return;

    const correo = form.querySelector('#login_correo');
    const password = form.querySelector('#login_password');
    const boton = form.querySelector('button[type="submit"]');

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

    form.addEventListener('submit', (e) => {
        correo.value = correo.value.trim().toLowerCase();

        if (!correo.value || !password.value) {
            e.preventDefault();
            mostrarError('Escribe tu correo y tu contraseña.');
            (correo.value ? password : correo).focus();
            return;
        }
        if (!correo.checkValidity()) {
            e.preventDefault();
            mostrarError('Escribe un correo electrónico válido.');
            correo.focus();
            return;
        }

        // Evita doble envío mientras el servidor responde.
        boton.disabled = true;
        boton.textContent = 'Entrando...';
    });
});