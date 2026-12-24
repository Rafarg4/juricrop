// Vista previa de cómo se reparte un pago entre mora y cuotas (misma lógica que RegistroDePagos)
(function () {
    var form = document.getElementById('pago-form');
    if (!form) return;

    var dec = parseInt(form.dataset.dec, 10);
    var sym = form.dataset.sym;
    var cuotas = JSON.parse(form.dataset.cuotas);
    var input = form.querySelector('[name="monto"]');
    var fecha = form.querySelector('[name="fecha"]');
    var condonar = form.querySelector('[name="condonar"]');
    var body = document.getElementById('aplica-body');
    var $ = function (id) { return document.getElementById(id); };
    var f = Math.pow(10, dec);
    var round = function (x) { return Math.round((x + Number.EPSILON) * f) / f; };
    var fmt = function (x) { return sym + ' ' + new Intl.NumberFormat('de-DE', { minimumFractionDigits: dec, maximumFractionDigits: dec }).format(x); };
    var sum = function (list, fn) { return round(list.reduce(function (s, c) { return s + fn(c); }, 0)); };

    // Mora de cada cuota después del descuento (se reparte de la más antigua a la más nueva).
    function morasNetas() {
        var resto = condonado();
        return cuotas.map(function (c) {
            var d = round(Math.min(c.mora, resto));
            resto = round(resto - d);
            return round(c.mora - d);
        });
    }

    function totales() {
        var netas = morasNetas();
        var saldo = sum(cuotas, function (c) { return c.saldo; });
        var mora = sum(cuotas, function (c) { return c.mora; });
        var vencido = round(cuotas.reduce(function (s, c, i) { return c.vencida ? s + c.saldo + netas[i] : s; }, 0));
        var proxima = cuotas[0] ? round(cuotas[0].saldo + netas[0]) : 0;
        return { saldo: saldo, mora: mora, vencido: vencido, proxima: proxima };
    }

    var atajo = null;

    function pills() {
        var t = totales();
        var set = function (key, label, value, show) {
            var b = form.querySelector('[data-fill="' + key + '"]');
            if (!b) return;
            b.style.display = show ? '' : 'none';
            b.dataset.value = value;
            b.textContent = label + ' · ' + fmt(value);
        };
        var c = cuotas[0];
        set('proxima', c ? (c.ref ? c.etq : 'Cuota ' + c.etq) + (c.mora > 0 ? ' + mora' : '') : '', t.proxima, !!c);
        set('vencido', 'Todo lo vencido' + (t.mora > 0 ? ' + mora' : ''), t.vencido, t.vencido > 0);
        set('total', 'Cancelar todo', round(t.saldo + t.mora - Math.min(condonado(), t.mora)), true);
        if (atajo) {
            var b = form.querySelector('[data-fill="' + atajo + '"]');
            if (b && input.value !== b.dataset.value) input.value = b.dataset.value;
        }
    }

    function condonado() {
        return condonar ? Math.max(round(parseFloat(condonar.value) || 0), 0) : 0;
    }

    function render() {
        pills(); // primero: si el monto vino de un atajo, se actualiza con el descuento
        var t = totales();
        var monto = round(parseFloat(input.value) || 0);
        var cond = condonado();
        var restante = monto, porCondonar = Math.min(cond, t.mora), rows = [];

        cuotas.forEach(function (c) {
            var mora = c.mora;
            var cnd = round(Math.min(mora, porCondonar));
            porCondonar = round(porCondonar - cnd);
            mora = round(mora - cnd);
            var paga = round(Math.min(mora, Math.max(restante, 0)));
            restante = round(restante - paga);
            var aplica = 0;
            if (paga >= mora) {
                aplica = round(Math.min(c.saldo, Math.max(restante, 0)));
                restante = round(restante - aplica);
            }

            var badge = aplica <= 0 ? '' : (aplica >= c.saldo
                ? '<span class="badge badge-green" style="margin-top:4px">Queda pagada</span>'
                : '<span class="badge badge-amber" style="margin-top:4px">Queda parcial</span>');
            var detalle = [];
            if (c.mora > 0) {
                detalle.push('<span style="color:var(--danger)">Mora ' + fmt(c.mora) + ' · ' + c.dias + ' días' + (c.pun > 0 ? ' (incl. punitorio ' + fmt(c.pun) + ')' : '') + '</span>');
            }
            var lineas = '';
            if (cnd > 0) lineas += '<div style="font-size:12px" class="text-2">Descuento ' + fmt(cnd) + '</div>';
            if (paga > 0) lineas += '<div style="font-size:12px;color:var(--danger)">Mora ' + fmt(paga) + '</div>';
            if (aplica > 0) lineas += '<div style="font-size:12px" class="text-2">Cuota ' + fmt(aplica) + '</div>';
            var total = round(paga + aplica);

            rows.push('<tr' + (total > 0 || cnd > 0 ? ' class="row-aplica"' : '') + '><td><strong>' + c.etq + '</strong> <span class="muted" style="font-size:12px">· ' +
                c.venc + '</span><div style="font-size:12px" class="text-2">Saldo ' + fmt(c.saldo) +
                (c.vencida && c.mora <= 0 ? ' · <span style="color:var(--danger)">vencida</span>' : '') + '</div>' +
                (detalle.length ? '<div style="font-size:12px">' + detalle.join('') + '</div>' : '') +
                '</td><td class="num"><strong>' + (total > 0 ? fmt(total) : '—') + '</strong>' +
                (c.mora > 0 && (paga > 0 || cnd > 0) ? lineas : '') + '<div>' + badge + '</div></td></tr>');
        });

        body.innerHTML = rows.join('');
        $('res-saldo-actual').textContent = fmt(t.saldo);
        $('res-mora').textContent = fmt(t.mora);
        $('li-mora').style.display = t.mora > 0 ? '' : 'none';
        var pun = round(sum(cuotas, function (c) { return c.pun || 0; }));
        if ($('li-punitorio')) {
            $('res-punitorio').textContent = fmt(pun);
            $('li-punitorio').style.display = pun > 0 ? '' : 'none';
        }
        $('li-condonado').style.display = cond > 0 ? '' : 'none';
        $('res-condonado').textContent = '− ' + fmt(Math.min(cond, t.mora));
        $('res-pago').textContent = fmt(monto);
        var adeudado = round(t.saldo + t.mora - Math.min(cond, t.mora));
        $('res-saldo').textContent = fmt(Math.max(round(adeudado - monto), 0));

        var error = '';
        if (cond > t.mora) error = 'El descuento supera la mora pendiente (' + fmt(t.mora) + ').';
        else if (monto > adeudado) error = 'El monto supera lo adeudado (' + fmt(adeudado) + (t.mora > 0 ? ', mora incluida' : '') + ').';
        $('res-error').style.display = error ? 'block' : 'none';
        $('res-error-txt').textContent = error;
        input.classList.toggle('is-invalid', monto > adeudado);
        if (condonar) condonar.classList.toggle('is-invalid', cond > t.mora);
        var tog = $('condonar-toggle');
        if (tog) tog.style.display = t.mora > 0 ? '' : 'none';
    }

    form.querySelectorAll('[data-fill]').forEach(function (btn) {
        btn.addEventListener('click', function () { atajo = btn.dataset.fill; input.value = btn.dataset.value; render(); input.focus(); });
    });
    input.addEventListener('input', function () { atajo = null; render(); });
    if (condonar) {
        // El descuento queda oculto hasta que se lo pide.
        $('condonar-toggle').addEventListener('click', function () {
            var sec = $('condonar-section');
            sec.hidden = !sec.hidden;
            this.setAttribute('aria-expanded', String(!sec.hidden));
            this.classList.toggle('pill-active', !sec.hidden);
            if (!sec.hidden) { condonar.focus(); condonar.select(); }
            else { condonar.value = 0; render(); }
        });
        condonar.addEventListener('input', render);
        $('condonar-todo').addEventListener('click', function () {
            condonar.value = totales().mora;
            render();
            $('motivo_condonacion').focus();
        });
    }

    // La mora depende de la fecha del pago: se recalcula en el servidor.
    var pedido = 0;
    fecha.addEventListener('change', function () {
        if (!fecha.value) return;
        var id = ++pedido;
        fetch(form.dataset.moraUrl + '?fecha=' + encodeURIComponent(fecha.value), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || id !== pedido) return;
                cuotas = data;
                render();
            });
    });

    pills();
    if (input.value && input.value === (form.querySelector('[data-fill="proxima"]') || {}).dataset?.value) atajo = 'proxima';
    render();
})();
