// Menú de usuario: modales para cambiar credenciales y eliminar la cuenta.
// Los formularios se envían con fetch y el servidor responde JSON, así los errores
// (p. ej. "contraseña actual incorrecta") salen dentro del modal sin recargar la página.
document.addEventListener('DOMContentLoaded', () => {
    const modales = {
        credenciales: document.getElementById('modal-cuenta-credenciales'),
        eliminar:     document.getElementById('modal-cuenta-eliminar'),
    };
    if (!modales.credenciales || !modales.eliminar) return;

    const menu       = document.querySelector('.user-menu');
    const formCred   = document.getElementById('form-cuenta-credenciales');
    const formElim   = document.getElementById('form-cuenta-eliminar');
    const MIN        = 8;
    let timerCierre  = null;

    // ------------------------------------------------------------ utilidades

    const caja = (form, tipo) => form.querySelector(tipo === 'exito' ? '[data-cuenta-exito]' : '[data-cuenta-error]');

    function mostrarError(form, texto) {
        const e = caja(form, 'error');
        const ok = caja(form, 'exito');
        if (ok) ok.hidden = true;
        e.textContent = texto;
        e.hidden = false;
    }

    function limpiarAvisos(form) {
        form.querySelectorAll('[data-cuenta-error], [data-cuenta-exito]').forEach((c) => { c.hidden = true; c.textContent = ''; });
    }

    function ocupado(form, activo, textoOcupado) {
        const boton = form.querySelector('button[type="submit"]');
        const texto = boton.querySelector('[data-cuenta-texto-enviar]');
        if (!boton.dataset.textoOriginal) boton.dataset.textoOriginal = texto.textContent;
        boton.disabled = activo;
        texto.textContent = activo ? textoOcupado : boton.dataset.textoOriginal;
    }

    function abierto() {
        return Object.values(modales).find((m) => m.classList.contains('is-open')) || null;
    }

    // ------------------------------------------------------------ abrir / cerrar

    function abrir(nombre) {
        const modal = modales[nombre];
        if (!modal) return;
        clearTimeout(timerCierre);
        if (menu) menu.removeAttribute('open'); // cierra el desplegable del usuario

        const form = modal.querySelector('form');
        form.reset();
        limpiarAvisos(form);
        ocupado(form, false, '');
        modal.classList.add('is-open');

        // En credenciales el cursor va a la nueva contraseña (el correo ya viene escrito).
        const primero = nombre === 'credenciales'
            ? form.querySelector('#cuenta_password_nueva')
            : form.querySelector('input[type="password"]');
        if (primero) primero.focus();
    }

    function cerrar() {
        clearTimeout(timerCierre);
        const modal = abierto();
        if (!modal) return;
        modal.classList.remove('is-open');
        const resumen = menu && menu.querySelector('summary');
        if (resumen) resumen.focus();
    }

    document.querySelectorAll('[data-cuenta-abrir]').forEach((b) =>
        b.addEventListener('click', () => abrir(b.dataset.cuentaAbrir)));

    Object.values(modales).forEach((m) => {
        m.querySelectorAll('[data-cuenta-cerrar]').forEach((b) => b.addEventListener('click', cerrar));
        // Clic fuera de la tarjeta cierra, pero solo si el clic empezó fuera
        // (así no se cierra al soltar el ratón después de seleccionar texto dentro).
        let empezoFuera = false;
        m.addEventListener('mousedown', (e) => { empezoFuera = e.target === m; });
        m.addEventListener('click', (e) => { if (e.target === m && empezoFuera) cerrar(); });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && abierto()) cerrar();
    });

    // ------------------------------------------------------------ envío

    async function enviar(form, textoOcupado) {
        ocupado(form, true, textoOcupado);
        limpiarAvisos(form);
        try {
            const respuesta = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            let datos = null;
            try { datos = await respuesta.json(); } catch (_) { /* la respuesta no era JSON */ }

            if (datos && datos.redirigir && (datos.ok || respuesta.status === 401)) {
                window.location.href = datos.redirigir; // cuenta eliminada o sesión vencida
                return null;
            }
            if (!datos) {
                mostrarError(form, 'No se pudo completar la acción. Intenta de nuevo.');
                ocupado(form, false, '');
                return null;
            }
            if (!datos.ok) {
                mostrarError(form, datos.error || 'No se pudo completar la acción.');
                ocupado(form, false, '');
                return null;
            }
            return datos;
        } catch (_) {
            mostrarError(form, 'No se pudo conectar con el servidor. Revisa tu conexión e intenta de nuevo.');
            ocupado(form, false, '');
            return null;
        }
    }

    // Cambiar credenciales
    const campoCorreo = formCred.elements.correo;
    formCred.addEventListener('submit', async (e) => {
        e.preventDefault();
        const correo    = campoCorreo.value.trim().toLowerCase();
        const nueva     = formCred.elements.password_nueva.value;
        const confirmar = formCred.elements.password_confirmar.value;
        const actual    = formCred.elements.password_actual.value;
        campoCorreo.value = correo;

        let error = null;
        let campo = null;
        if (correo && !campoCorreo.checkValidity()) { error = 'Escribe un correo electrónico válido.'; campo = campoCorreo; }
        else if (nueva && nueva.length < MIN) { error = `La contraseña nueva debe tener al menos ${MIN} caracteres.`; campo = formCred.elements.password_nueva; }
        else if (nueva && nueva !== confirmar) { error = 'Las contraseñas nuevas no coinciden.'; campo = formCred.elements.password_confirmar; }
        else if (!nueva && correo === campoCorreo.defaultValue) { error = 'No hay cambios que guardar.'; campo = campoCorreo; }
        else if (!actual) { error = 'Escribe tu contraseña actual para confirmar.'; campo = formCred.elements.password_actual; }

        if (error) {
            mostrarError(formCred, error);
            campo.focus();
            return;
        }

        const datos = await enviar(formCred, 'Guardando...');
        if (!datos) return;

        // Éxito: el correo guardado pasa a ser el valor por defecto y los campos de contraseña se vacían.
        campoCorreo.defaultValue = datos.correo || correo;
        ['password_nueva', 'password_confirmar', 'password_actual'].forEach((n) => { formCred.elements[n].value = ''; });
        ocupado(formCred, false, '');
        const ok = caja(formCred, 'exito');
        ok.textContent = datos.mensaje || 'Credenciales actualizadas.';
        ok.hidden = false;
        timerCierre = setTimeout(cerrar, 1600);
    });

    // Eliminar cuenta
    formElim.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!formElim.elements.password_actual.value) {
            mostrarError(formElim, 'Escribe tu contraseña para confirmar.');
            formElim.elements.password_actual.focus();
            return;
        }
        if (!formElim.elements.confirmar.checked) {
            mostrarError(formElim, 'Marca la casilla para confirmar que quieres eliminar tu cuenta.');
            formElim.elements.confirmar.focus();
            return;
        }
        await enviar(formElim, 'Eliminando...'); // si sale bien, el servidor manda a /login
    });

    // Si el navegador restaura la página desde caché (botón Atrás), no deja los botones bloqueados.
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            ocupado(formCred, false, '');
            ocupado(formElim, false, '');
        }
    });
});
