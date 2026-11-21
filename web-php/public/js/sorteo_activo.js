// Sorteo activo: abre y cierra el modal "Reprogramar fecha".
document.addEventListener('DOMContentLoaded', () => {
    const modal    = document.getElementById('modal-reprogramar');
    const abrir    = document.getElementById('btn-reprogramar-fecha');
    const cancelar = document.getElementById('btn-cancelar-reprogramar');
    const campo    = document.getElementById('nueva_fecha');
    if (!modal || !abrir) return;

    const cerrar = () => modal.classList.remove('is-open');

    abrir.addEventListener('click', () => modal.classList.add('is-open'));
    cancelar.addEventListener('click', cerrar);

    // Clic fuera de la tarjeta o tecla Esc
    modal.addEventListener('click', (ev) => { if (ev.target === modal) cerrar(); });
    document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') cerrar(); });

    // Abre el calendario al hacer clic en cualquier parte del campo
    if (campo && typeof campo.showPicker === 'function') {
        campo.addEventListener('click', () => campo.showPicker());
    }
});