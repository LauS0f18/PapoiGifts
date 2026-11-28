// public/js/confirmar.js
// Confirmación pública (sin login): evita el doble envío del formulario.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-confirmar');
    if (!form) return;

    const btn = form.querySelector('button[type="submit"]');
    const textoOriginal = btn ? btn.textContent : '';

    form.addEventListener('submit', (e) => {
        // Un segundo clic mientras la primera petición sigue en curso no debe reenviar.
        if (form.dataset.enviando) {
            e.preventDefault();
            return;
        }

        const csrf = form.querySelector('input[name="csrf_token"]');
        if (!csrf || !csrf.value) {
            e.preventDefault();
            window.location.reload(); // recarga la tarjeta para obtener un token nuevo
            return;
        }

        form.dataset.enviando = '1';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Confirmando...';
        }
    });

    // Si el navegador restaura la página con "Atrás", el botón no debe quedar bloqueado.
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        delete form.dataset.enviando;
        if (btn) {
            btn.disabled = false;
            btn.textContent = textoOriginal;
        }
    });
});
