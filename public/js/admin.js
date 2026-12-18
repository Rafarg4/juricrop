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

    // Confirmaciones de borrado
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
})();
