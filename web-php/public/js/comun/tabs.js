// Barra que se desliza bajo la pestaña activa (.tabs > .tab.active).
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.tabs').forEach((tabs) => {
    const barra = document.createElement('span');
    barra.className = 'tabs-indicador';
    tabs.appendChild(barra);

    const mover = () => {
      const activa = tabs.querySelector('.tab.active');
      if (!activa) return;
      barra.style.width = activa.offsetWidth + 'px';
      barra.style.transform = `translateX(${activa.offsetLeft}px)`;
    };

    mover();
    // La animación se activa después de la primera posición, para que no "viaje" al cargar.
    requestAnimationFrame(() => barra.classList.add('listo'));

    // Se reposiciona cuando grupos.js o grupo.js cambian la clase .active.
    tabs.querySelectorAll('.tab').forEach((t) =>
      new MutationObserver(mover).observe(t, { attributes: true, attributeFilter: ['class'] })
    );
    window.addEventListener('resize', mover);
    if (document.fonts) document.fonts.ready.then(mover); // la fuente nueva cambia los anchos
  });
});