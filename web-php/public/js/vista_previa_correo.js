// Vista previa del correo (pantalla "Nuevo sorteo"). Crea su propio modal, no requiere cambios en la vista.
document.addEventListener('DOMContentLoaded', () => {
    const form  = document.querySelector('form.sorteo-layout');
    const boton = document.getElementById('btn-vista-previa-correo');
    if (!form || !boton) return;

    const grupo = form.action.match(/\/grupos\/(\d+)\/sorteo/);
    if (!grupo) return;

    const input = document.getElementById('imagen_tarjeta');
    let urlImagen = null;
    if (input) {
        input.addEventListener('change', () => {
            if (urlImagen) { URL.revokeObjectURL(urlImagen); urlImagen = null; }
            const f = input.files[0];
            if (f) urlImagen = URL.createObjectURL(f);
        });
    }

    const modal = document.createElement('div');
    modal.className = 'modal-backdrop';
    modal.innerHTML = `
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="vp-titulo" style="max-width:640px;width:100%">
            <div class="modal-header">
                <h2 id="vp-titulo" class="modal-title">Vista previa del correo</h2>
                <p class="modal-subtitle" data-asunto></p>
            </div>
            <div class="alert-error" role="alert" data-error hidden></div>
            <iframe title="Vista previa del correo" sandbox="allow-same-origin"
                    style="width:100%;height:60vh;min-height:320px;border:1px solid #ddd;border-radius:9px;background:#fff;margin-bottom:16px"></iframe>
            <div class="modal-actions"><button type="button" class="btn-cancel" data-cerrar>Cerrar</button></div>
        </div>`;
    document.body.appendChild(modal);
    const iframe  = modal.querySelector('iframe');
    const asunto  = modal.querySelector('[data-asunto]');
    const errorEl = modal.querySelector('[data-error]');
    const cerrar  = () => modal.classList.remove('is-open');

    modal.querySelector('[data-cerrar]').addEventListener('click', cerrar);
    modal.addEventListener('click', (ev) => { if (ev.target === modal) cerrar(); });
    document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') cerrar(); });
    iframe.addEventListener('load', () => {
        const img = iframe.contentDocument && iframe.contentDocument.querySelector('img[data-imagen-tarjeta]');
        if (img && urlImagen) img.src = urlImagen; // la imagen elegida no se sube en la vista previa
    });

    boton.addEventListener('click', async () => {
        const datos = new FormData();
        ['csrf_token', 'tematica', 'fecha_evento', 'direccion_texto', 'url_ubicacion', 'mensaje_personalizado'].forEach((n) => {
            const c = form.querySelector(`[name="${n}"]:checked`) || form.querySelector(`[name="${n}"]`);
            if (c) datos.append(n, c.value);
        });
        if (input && input.files.length) datos.append('tiene_imagen', '1');

        errorEl.hidden = true; iframe.hidden = false; boton.disabled = true;
        try {
            const resp = await fetch(`/grupos/${grupo[1]}/correo/vista-previa`, { method: 'POST', body: datos, headers: { Accept: 'application/json' } });
            const json = await resp.json();
            if (!resp.ok || !json.ok) {
                errorEl.textContent = json.mensaje || 'No se pudo generar la vista previa.';
                errorEl.hidden = false; iframe.hidden = true;
            } else {
                asunto.textContent = json.asunto;
                iframe.srcdoc = json.html;
            }
        } catch (_) {
            errorEl.textContent = 'No se pudo conectar con el servidor.';
            errorEl.hidden = false; iframe.hidden = true;
        } finally {
            boton.disabled = false;
            modal.classList.add('is-open');
        }
    });
});
