// Modal "Crear nuevo grupo": abrir/cerrar y filas de integrantes.
(function () {
    'use strict';

    var MAX_TOTAL = 50;              // incluye al anfitrión
    var MAX_FILAS = MAX_TOTAL - 1;   // invitados

    var modal     = document.getElementById('modal-crear-grupo');
    var btnAbrir  = document.getElementById('btn-crear-grupo');
    var btnCerrar = document.getElementById('btn-cancelar-modal-grupo');
    var lista     = document.getElementById('lista-integrantes');
    var btnAdd    = document.getElementById('btn-agregar-integrante');
    var contador  = document.getElementById('contador-integrantes');
    if (!modal || !lista || !btnAdd) return;

    // La primera fila sirve de plantilla (se clona vacía).
    var plantilla = lista.querySelector('.member-row').cloneNode(true);

    function filas() {
        return lista.querySelectorAll('.member-row');
    }

    // Deja names/ids/for consecutivos: 0, 1, 2...
    function reindexar() {
        filas().forEach(function (fila, i) {
            fila.querySelectorAll('input').forEach(function (inp) {
                var campo = inp.type === 'email' ? 'correo' : 'nombre';
                inp.name = 'integrantes[' + i + '][' + campo + ']';
                inp.id   = 'integrante_' + campo + '_' + i;
            });
            fila.querySelectorAll('label').forEach(function (lb) {
                var inp = lb.parentNode.querySelector('input');
                if (inp) lb.setAttribute('for', inp.id);
            });
        });
    }

    // Anfitrión (1) + filas con algún dato. Habilita/deshabilita "Agregar".
    function actualizar() {
        var llenas = 0;
        filas().forEach(function (fila) {
            var v = Array.prototype.some.call(fila.querySelectorAll('input'), function (inp) {
                return inp.value.trim() !== '';
            });
            if (v) llenas++;
        });
        contador.textContent = (1 + llenas) + '/' + MAX_TOTAL;
        btnAdd.disabled = filas().length >= MAX_FILAS;
    }

    function abrir() {
        modal.classList.add('is-open');
        var primero = modal.querySelector('input');
        if (primero) primero.focus();
    }

    function cerrar() {
        modal.classList.remove('is-open');
    }

    function agregar() {
        if (filas().length >= MAX_FILAS) return;
        var nueva = plantilla.cloneNode(true);
        nueva.querySelectorAll('input').forEach(function (inp) { inp.value = ''; });
        lista.appendChild(nueva);
        reindexar();
        actualizar();
        nueva.querySelector('input').focus();
    }

    function quitar(fila) {
        if (filas().length === 1) {
            // Siempre queda una fila: solo se limpia.
            fila.querySelectorAll('input').forEach(function (inp) { inp.value = ''; });
        } else {
            fila.remove();
            reindexar();
        }
        actualizar();
    }

    if (btnAbrir)  btnAbrir.addEventListener('click', abrir);
    if (btnCerrar) btnCerrar.addEventListener('click', cerrar);
    btnAdd.addEventListener('click', agregar);

    // Clic en el fondo oscuro cierra; clic dentro de la tarjeta no.
    modal.addEventListener('click', function (e) {
        if (e.target === modal) cerrar();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) cerrar();
    });

    // Delegación: botones de quitar y cambios en los inputs.
    lista.addEventListener('click', function (e) {
        var b = e.target.closest('.btn-icon-remove');
        if (b) quitar(b.closest('.member-row'));
    });
    lista.addEventListener('input', actualizar);

    actualizar();
})();