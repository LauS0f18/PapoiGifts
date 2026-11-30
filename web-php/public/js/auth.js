// Acceso (/login): las pestañas deslizan entre "Iniciar sesión" y "Registrarse" sin cambiar de ruta.
// Los paneles inactivos llevan `inert` para que el teclado y los lectores de pantalla no entren en ellos.
document.addEventListener('DOMContentLoaded', () => {
    const tabs     = document.getElementById('auth-tabs');
    const track    = document.getElementById('auth-track');
    const viewport = document.getElementById('auth-viewport');
    const intro    = document.getElementById('auth-intro');
    if (!tabs || !track || !viewport) return;

    const paneles = {
        login:    document.getElementById('pane-login'),
        registro: document.getElementById('pane-registro'),
    };
    const botones = Array.from(tabs.querySelectorAll('.tab-btn'));
    const reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let modo = track.dataset.modo === 'registro' ? 'registro' : 'login';
    let timerIntro = null;

    // El panel activo manda sobre la altura: así la tarjeta se ajusta sin dejar huecos.
    const ajustarAlto = () => {
        viewport.style.height = paneles[modo].offsetHeight + 'px';
    };

    function cambiarTextos(animar) {
        if (!intro) return;
        const poner = () => {
            intro.querySelector('h1').textContent = intro.dataset[`${modo}Titulo`];
            intro.querySelector('p').textContent  = intro.dataset[`${modo}Texto`];
            intro.classList.remove('is-changing');
        };
        clearTimeout(timerIntro);
        if (!animar || reducir) { poner(); return; }
        intro.classList.add('is-changing');
        timerIntro = setTimeout(poner, 150);
    }

    function actualizarHash() {
        const url = modo === 'registro' ? '#registro' : location.pathname + location.search;
        history.replaceState(null, '', url); // solo el ancla: no es otra ruta ni recarga la página
    }

    function mostrar(nuevo, { animar = true, enfocar = false } = {}) {
        if (!paneles[nuevo]) return;
        const cambio = nuevo !== modo;
        modo = nuevo;

        track.dataset.modo = modo;
        tabs.dataset.modo  = modo;
        botones.forEach((b) => {
            const activa = b.dataset.modo === modo;
            b.classList.toggle('active', activa);
            b.setAttribute('aria-selected', String(activa));
        });
        Object.entries(paneles).forEach(([clave, panel]) => {
            const activo = clave === modo;
            panel.toggleAttribute('inert', !activo);
            panel.setAttribute('aria-hidden', String(!activo));
        });

        ajustarAlto();
        if (cambio) {
            cambiarTextos(animar);
            actualizarHash();
        }
        if (enfocar) {
            // preventScroll: enfocar un campo fuera de vista no debe desplazar el contenedor.
            const primero = paneles[modo].querySelector('input:not([type="hidden"])');
            if (primero) primero.focus({ preventScroll: true });
        }
    }

    botones.forEach((b) => b.addEventListener('click', () => mostrar(b.dataset.modo, { enfocar: true })));

    // Flechas izquierda/derecha entre pestañas (patrón de accesibilidad de tablist).
    tabs.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        const nuevo = modo === 'login' ? 'registro' : 'login';
        mostrar(nuevo);
        document.getElementById(`tab-${nuevo}`).focus();
        e.preventDefault();
    });

    // El contenedor tiene overflow oculto: nunca debe quedarse desplazado de lado.
    viewport.addEventListener('scroll', () => { viewport.scrollLeft = 0; });

    // Si la altura del panel activo cambia (aparece un error, se escribe una pista...), se reajusta.
    if ('ResizeObserver' in window) {
        const observador = new ResizeObserver(ajustarAlto);
        Object.values(paneles).forEach((p) => observador.observe(p));
    }
    window.addEventListener('resize', ajustarAlto);

    // /login#registro abre directo el registro (el servidor manda si hubo un error en el formulario).
    window.addEventListener('hashchange', () => {
        mostrar(location.hash === '#registro' ? 'registro' : 'login', { enfocar: false });
    });

    // Estado inicial sin animación; las transiciones se activan en el siguiente cuadro.
    const inicial = (modo === 'login' && location.hash === '#registro') ? 'registro' : modo;
    mostrar(inicial, { animar: false });
    requestAnimationFrame(() => requestAnimationFrame(() => tabs.closest('.login-card').classList.add('is-ready')));
});
