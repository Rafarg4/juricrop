// Panel de administración — interacciones (sin dependencias)
(function () {
    // Menú lateral en móvil
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('backdrop');
    var toggle = document.getElementById('menu-toggle');
    function setMenu(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        backdrop && backdrop.classList.toggle('open', open);
    }
    toggle && toggle.addEventListener('click', function () { setMenu(!sidebar.classList.contains('open')); });
    backdrop && backdrop.addEventListener('click', function () { setMenu(false); });

    // Alertas: cerrar manualmente y auto-ocultar las de éxito
    document.querySelectorAll('.alert').forEach(function (alert) {
        var close = alert.querySelector('.close');
        close && close.addEventListener('click', function () { alert.remove(); });
        if (alert.hasAttribute('data-dismissible')) {
            setTimeout(function () {
                alert.style.transition = 'opacity .4s';
                alert.style.opacity = '0';
                setTimeout(function () { alert.remove(); }, 400);
            }, 4500);
        }
    });

    // Pestañas: <nav data-tabs> con botones [data-tab] que muestran el [data-panel] del mismo nombre.
    // La pestaña elegida queda en la URL (#pagos) para volver a ella al recargar.
    document.querySelectorAll('[data-tabs]').forEach(function (nav) {
        var botones = nav.querySelectorAll('[data-tab]');
        var paneles = document.querySelectorAll('[data-panel]');
        var nombres = Array.prototype.map.call(botones, function (b) { return b.dataset.tab; });

        function mostrar(nombre, actualizarUrl) {
            botones.forEach(function (b) {
                var on = b.dataset.tab === nombre;
                b.classList.toggle('active', on);
                b.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            paneles.forEach(function (p) { p.hidden = p.dataset.panel !== nombre; });
            if (actualizarUrl) history.replaceState(null, '', '#' + nombre);
        }

        botones.forEach(function (b) {
            b.addEventListener('click', function () { mostrar(b.dataset.tab, true); });
        });
        var hash = location.hash.replace('#', '');
        mostrar(nombres.indexOf(hash) >= 0 ? hash : (nav.dataset.default || nombres[0]), false);
    });

    // Paginación en pantalla: <table data-paginar="10">. Si hay más filas, muestra de a N.
    // Abre en la página de la fila marcada con data-actual (ej. la próxima cuota a pagar).
    document.querySelectorAll('table[data-paginar]').forEach(function (tabla) {
        var porPagina = parseInt(tabla.dataset.paginar, 10) || 10;
        var filas = Array.prototype.slice.call(tabla.tBodies[0] ? tabla.tBodies[0].rows : []);
        if (filas.length <= porPagina) return;

        var paginas = Math.ceil(filas.length / porPagina);
        var actual = tabla.querySelector('tbody tr[data-actual]');
        var pagina = actual ? Math.floor(filas.indexOf(actual) / porPagina) + 1 : 1;

        var wrap = document.createElement('div');
        wrap.className = 'pagination-wrap no-print';
        wrap.innerHTML = '<nav aria-label="Paginación"><span data-info></span><span class="paginas" data-botones></span></nav>';
        var contenedor = tabla.closest('.table-wrap') || tabla;
        contenedor.parentNode.insertBefore(wrap, contenedor.nextSibling);
        var info = wrap.querySelector('[data-info]');
        var botones = wrap.querySelector('[data-botones]');

        function boton(texto, destino, opciones) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-sm' + (opciones && opciones.activo ? ' activo' : '');
            b.innerHTML = texto;
            if (opciones && opciones.titulo) b.title = opciones.titulo;
            if (destino === null) b.disabled = true;
            else b.addEventListener('click', function () { ir(destino); });
            return b;
        }

        function ir(n) {
            pagina = Math.min(Math.max(n, 1), paginas);
            var desde = (pagina - 1) * porPagina;
            filas.forEach(function (f, i) { f.hidden = i < desde || i >= desde + porPagina; });
            info.textContent = 'Mostrando ' + (desde + 1) + '–' + Math.min(desde + porPagina, filas.length) + ' de ' + filas.length;

            botones.innerHTML = '';
            botones.appendChild(boton('‹', pagina > 1 ? pagina - 1 : null, { titulo: 'Anterior' }));
            var ultimo = 0;
            for (var p = 1; p <= paginas; p++) {
                if (p === 1 || p === paginas || Math.abs(p - pagina) <= 1) {
                    if (ultimo && p - ultimo > 1) {
                        var puntos = document.createElement('span');
                        puntos.className = 'puntos';
                        puntos.textContent = '…';
                        botones.appendChild(puntos);
                    }
                    botones.appendChild(boton(String(p), p, { activo: p === pagina }));
                    ultimo = p;
                }
            }
            botones.appendChild(boton('›', pagina < paginas ? pagina + 1 : null, { titulo: 'Siguiente' }));
        }

        ir(pagina);
    });

    // Las confirmaciones (form[data-confirm]) las maneja el modal propio: partials/modal-confirmar.

    // Aviso "Cargando…" en formularios y enlaces marcados con data-cargando (evita esperar sin saber si recarga o hacer doble clic).
    function mostrarCargando(texto) {
        var capa = document.getElementById('cargando');
        if (!capa) {
            capa = document.createElement('div');
            capa.id = 'cargando';
            capa.className = 'cargando';
            capa.setAttribute('role', 'status');
            capa.setAttribute('aria-live', 'polite');
            capa.innerHTML = '<div class="cargando-barra"><span></span></div><div class="cargando-caja"><span class="cargando-puntos"><i></i><i></i><i></i></span><span class="cargando-texto"></span></div>';
            document.body.appendChild(capa);
        }
        capa.querySelector('.cargando-texto').textContent = texto || 'Cargando…';
        capa.classList.add('visible');
    }
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form.hasAttribute('data-cargando')) return;
        mostrarCargando(form.getAttribute('data-cargando'));
        form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
    });
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-cargando]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || a.target === '_blank') return;
        mostrarCargando(a.getAttribute('data-cargando'));
    });
    // Al volver con el botón "atrás" el navegador puede mostrar la página guardada: se oculta el aviso.
    window.addEventListener('pageshow', function () {
        var capa = document.getElementById('cargando');
        if (capa) capa.classList.remove('visible');
        document.querySelectorAll('form[data-cargando] button[type="submit"]').forEach(function (b) { b.disabled = false; });
    });

    // "Cargando…" también al recargar la página o al ir a otra (enlaces, F5, atrás/adelante).
    // No se muestra en descargas (exportar a Excel) ni en enlaces que abren otra pestaña.
    var ultimoEnlace = null;
    document.addEventListener('click', function (e) { ultimoEnlace = e.target.closest('a'); }, true);
    window.addEventListener('beforeunload', function () {
        var a = ultimoEnlace;
        ultimoEnlace = null;
        if (a && (a.hasAttribute('download') || /[?&]exportar=/.test(a.href) || a.target === '_blank' || /^(mailto|tel):/.test(a.href))) return;
        var capa = document.getElementById('cargando');
        if (capa && capa.classList.contains('visible')) return;
        mostrarCargando('Cargando…');
        setTimeout(function () { var c = document.getElementById('cargando'); if (c) c.classList.remove('visible'); }, 15000);
    });

    // Selects con búsqueda en vivo: <select data-buscable> se reemplaza por un campo donde se escribe y se filtra al instante.
    function sinTildes(t) { return (t || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
    document.querySelectorAll('select[data-buscable]').forEach(function (select) {
        if (select.disabled) return;
        var opciones = Array.prototype.filter.call(select.options, function (o) { return o.value !== ''; });
        var caja = document.createElement('div');
        caja.className = 'buscable';
        var input = document.createElement('input');
        input.type = 'text';
        input.autocomplete = 'off';
        input.placeholder = select.getAttribute('data-buscable') || 'Escribí para buscar…';
        if (select.classList.contains('is-invalid')) input.classList.add('is-invalid');
        var lista = document.createElement('ul');
        lista.className = 'buscable-lista';
        lista.hidden = true;
        caja.appendChild(input);
        caja.appendChild(lista);
        select.parentNode.insertBefore(caja, select);
        select.classList.add('buscable-oculto');
        select.tabIndex = -1;
        if (select.id) { input.id = select.id + '_buscar'; var lbl = document.querySelector('label[for="' + select.id + '"]'); if (lbl) lbl.htmlFor = input.id; }

        var activo = -1, visibles = [];
        function textoElegido() { var o = select.selectedOptions[0]; return o && o.value !== '' ? o.textContent.trim() : ''; }
        input.value = textoElegido();

        function pintar() {
            var palabras = sinTildes(input.value).split(/\s+/).filter(Boolean);
            visibles = opciones.filter(function (o) { var t = sinTildes(o.textContent); return palabras.every(function (p) { return t.indexOf(p) !== -1; }); }).slice(0, 50);
            lista.innerHTML = '';
            if (!visibles.length) {
                var li = document.createElement('li');
                li.className = 'vacio';
                li.textContent = 'Sin resultados';
                lista.appendChild(li);
            }
            visibles.forEach(function (o, i) {
                var li = document.createElement('li');
                li.textContent = o.textContent.trim();
                li.dataset.i = i;
                if (o.selected) li.classList.add('elegido');
                lista.appendChild(li);
            });
            activo = visibles.length ? 0 : -1;
            marcar();
            lista.hidden = false;
        }
        function marcar() {
            lista.querySelectorAll('li[data-i]').forEach(function (li) { li.classList.toggle('activo', +li.dataset.i === activo); });
            var li = lista.querySelector('li.activo');
            if (li) li.scrollIntoView({ block: 'nearest' });
        }
        function elegir(i) {
            var o = visibles[i];
            if (!o) return;
            select.value = o.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            input.value = o.textContent.trim();
            input.classList.remove('is-invalid');
            lista.hidden = true;
        }
        input.addEventListener('focus', function () { input.select(); pintar(); });
        input.addEventListener('input', pintar);
        input.addEventListener('keydown', function (e) {
            if (lista.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) { pintar(); return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); activo = Math.min(activo + 1, visibles.length - 1); marcar(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); activo = Math.max(activo - 1, 0); marcar(); }
            else if (e.key === 'Enter') { if (!lista.hidden) { e.preventDefault(); elegir(activo); } }
            else if (e.key === 'Escape') { lista.hidden = true; input.value = textoElegido(); }
        });
        lista.addEventListener('mousedown', function (e) { var li = e.target.closest('li[data-i]'); if (li) { e.preventDefault(); elegir(+li.dataset.i); } });
        input.addEventListener('blur', function () { setTimeout(function () { lista.hidden = true; input.value = textoElegido(); }, 120); });
        // Si el formulario se envía sin elegir, se marca el campo visible.
        select.addEventListener('invalid', function () { input.classList.add('is-invalid'); input.focus(); });
    });
})();
