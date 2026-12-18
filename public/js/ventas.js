// Vista previa en vivo del plan de cuotas (misma lógica que App\Services\PlanDePagos)
(function () {
    var form = document.getElementById('venta-form');
    if (!form) return;

    var $ = function (name) { return form.querySelector('[name="' + name + '"]'); };
    var out = function (id) { return document.getElementById(id); };

    function decimales() {
        var opt = $('moneda').selectedOptions[0];
        return opt ? parseInt(opt.dataset.dec || '2', 10) : 2;
    }
    function simbolo() {
        var opt = $('moneda').selectedOptions[0];
        return opt ? opt.dataset.sym : '';
    }
    function round(x, d) { var f = Math.pow(10, d); return Math.round((x + Number.EPSILON) * f) / f; }
    function fmt(x, d) {
        return simbolo() + ' ' + new Intl.NumberFormat('de-DE', { minimumFractionDigits: d, maximumFractionDigits: d }).format(x);
    }
    function num(name) { var v = parseFloat(($(name) || {}).value); return isNaN(v) ? 0 : v; }
    function addMonths(iso, k) {
        var p = iso.split('-').map(Number);
        var y = p[0], m = p[1] - 1 + k, d = p[2];
        var y2 = y + Math.floor(m / 12), m2 = ((m % 12) + 12) % 12;
        var last = new Date(Date.UTC(y2, m2 + 1, 0)).getUTCDate();
        var dd = Math.min(d, last);
        return String(dd).padStart(2, '0') + '/' + String(m2 + 1).padStart(2, '0') + '/' + y2;
    }

    function calcular() {
        var d = decimales();
        var total = num('precio_total'), entrega = num('entrega_inicial'), tasa = num('tasa_interes');
        var n = parseInt(($('cantidad_cuotas') || {}).value, 10) || 0;
        var primer = ($('fecha_primer_vencimiento') || {}).value;
        var P = round(total - entrega, d);
        var body = out('preview-body');

        out('sum-total').textContent = fmt(total, d);
        out('sum-entrega').textContent = fmt(entrega, d);
        out('sum-financiado').textContent = fmt(Math.max(P, 0), d);

        if (P <= 0 || n < 1 || n > 360 || !primer) {
            out('sum-cuota').textContent = '—';
            out('sum-cuota-sub').textContent = 'Completa precio, cuotas y vencimiento';
            out('sum-intereses').textContent = '—';
            out('sum-total-cuotas').textContent = '—';
            out('sum-total-final').textContent = '—';
            body.innerHTML = '<tr><td colspan="6" class="muted" style="text-align:center;padding:28px">La vista previa aparecerá aquí.</td></tr>';
            return;
        }

        var i = tasa / 12 / 100;
        var cuota = round(i > 0 ? P * i / (1 - Math.pow(1 + i, -n)) : P / n, d);
        var saldo = P, totalInt = 0, rows = [];
        for (var k = 1; k <= n; k++) {
            var interes = round(saldo * i, d);
            var ultima = k === n;
            var capital = ultima ? saldo : round(cuota - interes, d);
            saldo = round(saldo - capital, d);
            totalInt += interes;
            var monto = ultima ? round(capital + interes, d) : cuota;
            rows.push('<tr><td>' + k + '</td><td>' + addMonths(primer, k - 1) + '</td><td class="num">' + fmt(capital, d) +
                '</td><td class="num">' + fmt(interes, d) + '</td><td class="num"><strong>' + fmt(monto, d) +
                '</strong></td><td class="num">' + fmt(Math.max(saldo, 0), d) + '</td></tr>');
        }
        totalInt = round(totalInt, d);

        out('sum-cuota').textContent = fmt(cuota, d);
        out('sum-cuota-sub').textContent = n + ' cuotas mensuales' + (tasa > 0 ? ' · ' + tasa + '% anual' : ' · sin interés');
        out('sum-intereses').textContent = fmt(totalInt, d);
        out('sum-total-cuotas').textContent = fmt(P + totalInt, d);
        out('sum-total-final').textContent = fmt(entrega + P + totalInt, d);
        body.innerHTML = rows.join('');
    }

    form.addEventListener('input', calcular);
    form.addEventListener('change', calcular);
    calcular();
})();
