// public/js/sorteo_nuevo.js
// Pestaña "Nuevo sorteo": seleccionar participantes, ajustar K, avisar si el sorteo no es viable
// y enviarlo al servidor (/api/grupos/{id}/validar-k y /sortear). Nunca recibe las asignaciones.
(function () {
    'use strict';

    var form = document.querySelector('form.sorteo-layout');
    if (!form) return;   // el grupo tiene un sorteo activo: no hay formulario

    var MINIMO = 3;

    var idGrupo   = (form.getAttribute('action').match(/\/grupos\/(\d+)\//) || [])[1];
    var csrf      = form.querySelector('input[name="csrf_token"]').value;
    var todos     = document.getElementById('seleccionar-todos');
    var inputK    = document.getElementById('regla_k');
    var ayudaK    = document.getElementById('regla-k-ayuda');
    var btnEnviar = form.querySelector('button[type="submit"]');
    var previos   = parseInt(inputK.dataset.sorteosPrevios || '0', 10);
    var textoBtn  = btnEnviar.innerHTML;

    // Aviso de errores (se crea una vez, encima de los botones)
    var aviso = document.createElement('div');
    aviso.className = 'alert-error';
    aviso.setAttribute('role', 'alert');
    aviso.hidden = true;
    btnEnviar.parentNode.parentNode.insertBefore(aviso, btnEnviar.parentNode);

    var viable      = false;   // ¿la última validación fue favorable?
    var enviando    = false;
    var controlador = null;    // para cancelar una validación vieja
    var temporizador = null;

    function casillas() {
        return Array.prototype.slice.call(form.querySelectorAll('input[name="participantes[]"]:not(:disabled)'));
    }
    function elegidos() {
        return casillas().filter(function (c) { return c.checked; });
    }

    function mostrarAviso(texto) {
        aviso.textContent = texto || '';
        aviso.hidden = !texto;
    }

    function actualizarBoton() {
        btnEnviar.disabled = enviando || !viable;
    }

    // "Seleccionar todos" refleja el estado de las casillas
    function sincronizarTodos() {
        var lista = casillas();
        var marcadas = elegidos().length;
        todos.checked = lista.length > 0 && marcadas === lista.length;
        todos.indeterminate = marcadas > 0 && marcadas < lista.length;
    }

    // Mismo cálculo que SorteoService::kMaximo() en el servidor:
    // el menor entre los sorteos hechos y (elegidos - 2); sin historial, solo 0.
    function kMaximo(n) {
        return Math.max(0, Math.min(previos, n - 2));
    }

    function ajustarK() {
        var max = kMaximo(elegidos().length);
        inputK.max = max;
        inputK.readOnly = max === 0;

        var valor = parseInt(inputK.value, 10);
        if (isNaN(valor) || valor < 0) valor = 0;
        if (valor > max) valor = max;
        inputK.value = valor;

        if (max === 0) {
            ayudaK.textContent = previos === 0
                ? 'Aún no hay sorteos anteriores en este grupo, así que la regla es 0 (sin restricción).'
                : 'Con los participantes elegidos la regla solo puede ser 0.';
        } else {
            ayudaK.textContent = 'Veces que un destinatario puede repetirse en todo el historial '
                + '(1 = nunca se repite). Máximo: ' + max + '.';
        }
    }

    function datos() {
        var fd = new FormData(form);
        fd.delete('imagen_tarjeta');   // TODO: la imagen se subirá cuando exista StorageService
        return fd;
    }

    // Pregunta al servidor si el sorteo es posible con la selección y la K actuales
    function validar() {
        clearTimeout(temporizador);
        temporizador = setTimeout(function () {
            if (controlador) controlador.abort();

            if (elegidos().length < MINIMO) {
                viable = false;
                mostrarAviso('Selecciona al menos ' + MINIMO + ' participantes confirmados.');
                actualizarBoton();
                return;
            }

            controlador = new AbortController();
            var fd = new FormData();
            elegidos().forEach(function (c) { fd.append('participantes[]', c.value); });
            fd.append('regla_k', inputK.value);

            fetch('/api/grupos/' + idGrupo + '/validar-k', {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrf },
                body: fd,
                signal: controlador.signal
            })
                .then(function (r) { return r.json().then(function (j) { return { estado: r.status, datos: j }; }); })
                .then(function (r) {
                    if (r.estado === 401) { window.location.href = '/login'; return; }
                    if (!r.datos.ok) {
                        viable = false;
                        mostrarAviso(r.datos.error || 'No se pudo validar el sorteo.');
                    } else {
                        viable = r.datos.viable;
                        mostrarAviso(r.datos.viable ? '' : r.datos.motivo);
                    }
                    actualizarBoton();
                })
                .catch(function (e) {
                    if (e.name === 'AbortError') return;
                    viable = false;
                    mostrarAviso('No se pudo validar el sorteo. Revisa tu conexión.');
                    actualizarBoton();
                });
        }, 250);
    }

    function alCambiarSeleccion() {
        sincronizarTodos();
        ajustarK();
        viable = false;       // hasta que el servidor confirme
        actualizarBoton();
        validar();
    }

    todos.addEventListener('change', function () {
        casillas().forEach(function (c) { c.checked = todos.checked; });
        alCambiarSeleccion();
    });

    casillas().forEach(function (c) { c.addEventListener('change', alCambiarSeleccion); });

    inputK.addEventListener('input', function () {
        ajustarK();
        viable = false;
        actualizarBoton();
        validar();
    });

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (enviando || !viable) return;

        if (!window.confirm('Se hará el sorteo y el grupo quedará bloqueado mientras el intercambio esté activo. ¿Continuar?')) {
            return;
        }

        enviando = true;
        btnEnviar.innerHTML = '<i class="bi bi-hourglass-split"></i> Sorteando...';
        actualizarBoton();
        mostrarAviso('');

        fetch('/api/grupos/' + idGrupo + '/sortear', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf },
            body: new FormData(form)
        })
            .then(function (r) { return r.json().then(function (j) { return { estado: r.status, datos: j }; }); })
            .then(function (r) {
                if (r.estado === 401) { window.location.href = '/login'; return; }
                if (r.datos.ok) {
                    window.location.href = r.datos.redirect;
                    return;
                }
                enviando = false;
                btnEnviar.innerHTML = textoBtn;
                mostrarAviso(r.datos.error || 'No se pudo realizar el sorteo.');
                actualizarBoton();
            })
            .catch(function () {
                enviando = false;
                btnEnviar.innerHTML = textoBtn;
                mostrarAviso('No se pudo realizar el sorteo. Revisa tu conexión.');
                actualizarBoton();
            });
    });

    // Estado inicial
    sincronizarTodos();
    ajustarK();
    actualizarBoton();
    validar();
})();