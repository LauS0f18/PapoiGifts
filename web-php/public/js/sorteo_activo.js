// Sorteo activo: modal "Reprogramar fecha" conectado al backend (POST /grupos/{id}/intercambio/reprogramar).
// Si la vista no trae el HTML del modal, este script lo crea.
document.addEventListener('DOMContentLoaded', () => {
    const abrir = document.getElementById('btn-reprogramar-fecha');
    if (!abrir) return;

    const grupo = location.pathname.match(/\/grupos\/(\d+)/);
    const csrf  = document.querySelector('input[name="csrf_token"]');
    let modal   = document.getElementById('modal-reprogramar');

    if (!modal && grupo && csrf) {
        modal = document.createElement('div');
        modal.className = 'modal-backdrop';
        modal.id = 'modal-reprogramar';
        modal.innerHTML = `
            <div class="modal-card modal-card-sm" role="dialog" aria-modal="true" aria-labelledby="mr-titulo">
                <div class="modal-header">
                    <h2 id="mr-titulo" class="modal-title">Reprogramar fecha</h2>
                    <p class="modal-subtitle">Elige la nueva fecha y hora del intercambio.</p>
                </div>
                <form action="/grupos/${grupo[1]}/intercambio/reprogramar" method="POST" class="modal-form" id="form-reprogramar">
                    <input type="hidden" name="csrf_token" value="${csrf.value}">
                    <div class="alert-error" role="alert" id="reprogramar-error" hidden></div>
                    <div class="input-group">
                        <label for="nueva_fecha">Nueva fecha y hora</label>
                        <input type="datetime-local" id="nueva_fecha" name="nueva_fecha" required>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn-cancel" id="btn-cancelar-reprogramar">Cancelar</button>
                        <button type="submit" class="btn-primary">Guardar fecha</button>
                    </div>
                </form>
            </div>`;
        document.body.appendChild(modal);
    }
    if (!modal) return;

    const cancelar = document.getElementById('btn-cancelar-reprogramar');
    const campo    = document.getElementById('nueva_fecha');
    const form     = document.getElementById('form-reprogramar');
    const errorBox = document.getElementById('reprogramar-error');

    const cerrar = () => modal.classList.remove('is-open');
    const mostrarError = (msg) => { if (errorBox) { errorBox.textContent = msg; errorBox.hidden = !msg; } };

    abrir.addEventListener('click', () => { mostrarError(''); modal.classList.add('is-open'); });
    if (cancelar) cancelar.addEventListener('click', cerrar);
    modal.addEventListener('click', (ev) => { if (ev.target === modal) cerrar(); });
    document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') cerrar(); });
    if (campo && typeof campo.showPicker === 'function') campo.addEventListener('click', () => campo.showPicker());

    if (!form) return;
    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        mostrarError('');
        const boton = form.querySelector('button[type="submit"]');
        boton.disabled = true;
        try {
            const resp = await fetch(form.action, {
                method: 'POST', body: new FormData(form),
                headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' },
            });
            const datos = await resp.json();
            if (!resp.ok || !datos.ok) { mostrarError(datos.mensaje || 'No se pudo reprogramar la fecha.'); return; }
            const fecha = document.querySelector('.active-exchange-date');
            if (fecha) fecha.textContent = `${datos.fecha_texto} · ${datos.hora_texto}`;
            cerrar();
        } catch (_) {
            mostrarError('No se pudo conectar con el servidor. Intenta de nuevo.');
        } finally {
            boton.disabled = false;
        }
    });
});
