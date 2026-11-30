// public/js/participantes.js
// Panel "Participantes" (views/dashboard/grupo/participantes.php):
// buscador en vivo, modales de agregar / editar / eliminar y validación previa al envío.
// El servidor vuelve a validar todo; esto solo ahorra viajes y da respuesta inmediata.
document.addEventListener('DOMContentLoaded', () => {
    const raiz = document.getElementById('participantes-root');
    if (!raiz) return;

    const base = raiz.dataset.base; // "/grupos/{id}/participantes"
    const filas = () => Array.from(raiz.querySelectorAll('tbody tr[data-participante]'));

    // Sin acentos ni mayúsculas, para buscar "jose" y encontrar "José".
    const plano = (t) =>
        String(t ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    // Como compara el servidor los duplicados: solo mayúsculas/minúsculas.
    const minusculas = (t) => String(t ?? '').toLowerCase().trim();

    // ---------------------------------------------------------------- buscador
    const buscador = document.getElementById('buscar-participante');
    const sinResultados = document.getElementById('participantes-sin-resultados');

    function filtrar() {
        const q = plano(buscador.value);
        let visibles = 0;
        filas().forEach((fila) => {
            const texto = plano(`${fila.dataset.nombre} ${fila.dataset.correo} ${fila.dataset.estado}`);
            const coincide = q === '' || texto.includes(q);
            fila.hidden = !coincide;
            if (coincide) visibles++;
        });
        if (sinResultados) sinResultados.hidden = q === '' || visibles !== 0;
    }

    if (buscador) {
        buscador.addEventListener('input', filtrar);
        buscador.addEventListener('search', filtrar); // la "x" para limpiar el campo
    }

    // ---------------------------------------------------------------- modales
    let abridor = null; // botón que abrió el modal, para devolverle el foco al cerrar

    function abrir(modal, boton) {
        abridor = boton || null;
        modal.classList.add('is-open');
        const primero = modal.querySelector('input:not([type="hidden"])');
        if (primero) {
            primero.focus();
            if (primero.select) primero.select();
        }
    }

    function cerrarTodos() {
        const habiaAbierto = raiz.ownerDocument.querySelector('.modal-backdrop.is-open[id^="modal-part-"]');
        document.querySelectorAll('.modal-backdrop.is-open[id^="modal-part-"]').forEach((m) => m.classList.remove('is-open'));
        if (habiaAbierto && abridor && document.contains(abridor)) abridor.focus();
        abridor = null;
    }

    const modales = document.querySelectorAll('.modal-backdrop[id^="modal-part-"]');
    modales.forEach((modal) => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) cerrarTodos(); // clic fuera de la tarjeta
        });
        modal.querySelectorAll('[data-cerrar-modal]').forEach((b) => b.addEventListener('click', cerrarTodos));
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') cerrarTodos();
    });

    const mostrarError = (form, mensaje) => {
        const caja = form.querySelector('[data-part-error]');
        if (!caja) return;
        caja.textContent = mensaje || '';
        caja.hidden = !mensaje;
    };

    // ---------------------------------------------------------------- agregar
    const modalCrear = document.getElementById('modal-part-crear');
    const formCrear = document.getElementById('form-crear-participante');

    raiz.querySelector('[data-part-crear]')?.addEventListener('click', (e) => {
        formCrear.reset();
        mostrarError(formCrear, '');
        abrir(modalCrear, e.currentTarget);
    });

    // ---------------------------------------------------------------- editar
    const modalEditar = document.getElementById('modal-part-editar');
    const formEditar = document.getElementById('form-editar-participante');
    const avisoCorreo = modalEditar.querySelector('[data-part-aviso-correo]');

    function actualizarAviso() {
        // Solo avisa de la nueva invitación cuando el correo realmente cambió.
        avisoCorreo.hidden = minusculas(formEditar.elements.correo.value) === formEditar.dataset.correoOriginal;
    }
    formEditar.elements.correo.addEventListener('input', actualizarAviso);

    raiz.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-part-editar]');
        if (!btn) return;
        formEditar.action = `${base}/${encodeURIComponent(btn.dataset.id)}/editar`;
        formEditar.dataset.id = btn.dataset.id;
        formEditar.dataset.correoOriginal = minusculas(btn.dataset.correo);
        formEditar.elements.nombre.value = btn.dataset.nombre || '';
        formEditar.elements.correo.value = btn.dataset.correo || '';
        mostrarError(formEditar, '');
        actualizarAviso();
        abrir(modalEditar, btn);
    });

    // ---------------------------------------------------------------- eliminar
    const modalEliminar = document.getElementById('modal-part-eliminar');
    const formEliminar = document.getElementById('form-eliminar-participante');

    raiz.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-part-eliminar]');
        if (!btn || btn.disabled) return;
        formEliminar.action = `${base}/${encodeURIComponent(btn.dataset.id)}/eliminar`;
        modalEliminar.querySelector('[data-part-nombre]').textContent = btn.dataset.nombre || '';
        abrir(modalEliminar, btn);
    });

    // ---------------------------------------------------------------- envío de formularios
    // Devuelve un mensaje de error o null. excluirId: el participante que se está editando.
    function validar(form, excluirId) {
        const nombre = form.elements.nombre.value.replace(/\s+/g, ' ').trim();
        const correo = form.elements.correo.value.trim();

        if (!nombre) return 'Escribe el nombre del participante.';
        if (nombre.length > 100) return 'El nombre no puede pasar de 100 caracteres.';
        if (!correo) return 'Escribe el correo electrónico.';
        if (correo.length > 150) return 'El correo no puede pasar de 150 caracteres.';
        if (!form.elements.correo.checkValidity()) return 'Escribe un correo electrónico válido.';

        for (const fila of filas()) {
            if (excluirId && fila.dataset.id === String(excluirId)) continue;
            if (minusculas(fila.dataset.correo) === minusculas(correo)) {
                return 'Ya hay un participante con ese correo en este grupo.';
            }
            if (minusculas(fila.dataset.nombre) === minusculas(nombre)) {
                return 'Ya hay un participante con ese nombre en este grupo. Usa otro para distinguirlos.';
            }
        }
        return null;
    }

    // Bloquea el botón para que un doble clic no mande dos veces (y no envíe dos correos).
    function bloquear(form, texto) {
        form.dataset.enviando = '1';
        form.querySelectorAll('button[type="submit"]').forEach((b) => {
            b.disabled = true;
            const etiqueta = b.querySelector('[data-part-texto-enviar]');
            if (etiqueta) {
                etiqueta.dataset.original = etiqueta.textContent;
                etiqueta.textContent = texto;
            }
        });
    }

    function desbloquear(form) {
        delete form.dataset.enviando;
        form.querySelectorAll('button[type="submit"]').forEach((b) => {
            b.disabled = false;
            const etiqueta = b.querySelector('[data-part-texto-enviar]');
            if (etiqueta && etiqueta.dataset.original) etiqueta.textContent = etiqueta.dataset.original;
        });
    }

    [
        [formCrear, () => null, 'Enviando invitación...'],
        [formEditar, () => formEditar.dataset.id, 'Guardando...'],
    ].forEach(([form, idExcluido, textoEnviando]) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.enviando) {
                e.preventDefault();
                return;
            }
            const error = validar(form, idExcluido());
            if (error) {
                e.preventDefault();
                mostrarError(form, error);
                return;
            }
            bloquear(form, textoEnviando);
        });
    });

    formEliminar.addEventListener('submit', (e) => {
        if (formEliminar.dataset.enviando) {
            e.preventDefault();
            return;
        }
        bloquear(formEliminar, 'Eliminando...');
    });

    // Si el navegador restaura la página con "Atrás", los botones no deben quedar bloqueados.
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) [formCrear, formEditar, formEliminar].forEach(desbloquear);
    });
});
