// Dashboard: filtra las tarjetas según la pestaña (Todos / En curso / Sin sorteo).
document.addEventListener('DOMContentLoaded', () => {
    const tabs   = document.querySelectorAll('.tab');
    const cards  = document.querySelectorAll('.group-card');
    const vacio  = document.getElementById('grupos-vacio');

    function filtrar(filtro) {
        let visibles = 0;

        cards.forEach((card) => {
            const mostrar = filtro === 'todos' || card.dataset.estado === filtro;
            card.hidden = !mostrar;
            if (mostrar) visibles++;
        });

        if (vacio) vacio.hidden = visibles !== 0;

        tabs.forEach((tab) => {
            const activa = tab.dataset.filtro === filtro;
            tab.classList.toggle('active', activa);
            tab.setAttribute('aria-selected', String(activa));
        });
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => filtrar(tab.dataset.filtro));
    });
});