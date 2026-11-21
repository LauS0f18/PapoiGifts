// Administrar grupo: muestra el panel de la pestaña seleccionada y oculta los demás.
document.addEventListener('DOMContentLoaded', () => {
    const tabs    = document.querySelectorAll('.tab');
    const paneles = document.querySelectorAll('.tab-panel');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => {
                const activa = t === tab;
                t.classList.toggle('active', activa);
                t.setAttribute('aria-selected', String(activa));
            });
            paneles.forEach((p) => {
                p.hidden = p.id !== tab.dataset.panel;
            });
        });
    });
});