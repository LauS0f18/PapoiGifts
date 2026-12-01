// Restablecer contraseña: longitud mínima y coincidencia antes de enviar.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-restablecer');
    if (!form) return;

    const password = form.querySelector('#password');
    const confirmar = form.querySelector('#password_confirmar');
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
        if (password.value.length < 8) {
            e.preventDefault();
            mostrarError('La contraseña debe tener al menos 8 caracteres.');
            password.focus();
        } else if (password.value !== confirmar.value) {
            e.preventDefault();
            mostrarError('Las contraseñas no coinciden.');
            confirmar.focus();
        } else {
            boton.disabled = true;
            boton.textContent = 'Guardando...';
        }
    });
});