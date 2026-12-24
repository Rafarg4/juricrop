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
    function addMonthsIso(iso, k) {
        var p = iso.split('-').map(Number);
        var m = p[1] - 1 + k;
        var y2 = p[0] + Math.floor(m / 12), m2 = ((m % 12) + 12) % 12;
        var last = new Date(Date.UTC(y2, m2 + 1, 0)).getUTCDate();
        return y2 + '-' + String(m2 + 1).padStart(2, '0') + '-' + String(Math.min(p[2], last)).padStart(2, '0');
    }
    function dmy(iso) { var p = iso.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }

    function calcular() {
        var d = decimales();
        var total = num('precio_total'), entrega = num('entrega_inicial'), tasa = num('tasa_interes');
        var n = parseInt(($('cantidad_cuotas') || {}).value, 10) || 0;
        var primer = ($('fecha_primer_vencimiento') || {}).value;
        var pactada = num('cuota_pactada');
        var nRef = parseInt(($('refuerzos_cantidad') || {}).value, 10) || 0;
        var montoRef = round(num('refuerzo_monto'), d);
        var primerRef = ($('fecha_primer_refuerzo') || {}).value;
        var cadaRef = parseInt(($('refuerzo_cada_meses') || {}).value, 10) || 12;
        if (nRef <= 0 || montoRef <= 0 || !primerRef) nRef = 0;

        var P = round(total - entrega, d);
        var C = round(P - nRef * montoRef, d); // capital a pagar en cuotas
        var body = out('preview-body');

        out('sum-total').textContent = fmt(total, d);
        out('sum-entrega').textContent = fmt(entrega, d);
        out('sum-financiado').textContent = fmt(Math.max(P, 0), d);

        if (P <= 0 || C <= 0 || n < 1 || n > 360 || !primer) {
            out('sum-cuota').textContent = '—';
            out('sum-cuota-sub').textContent = C <= 0 && P > 0 ? 'Los refuerzos cubren todo el monto a financiar' : 'Completa precio, cuotas y vencimiento';
            out('sum-intereses').textContent = '—';
            out('sum-total-cuotas').textContent = '—';
            out('sum-total-final').textContent = '—';
            body.innerHTML = '<tr><td colspan="6" class="muted" style="text-align:center;padding:28px">La vista previa aparecerá aquí.</td></tr>';
            return;
        }

        var items = [], cuota, k, saldo = C;
        if (pactada > 0) {
            cuota = round(pactada, d);
            var capFijo = round(C / n, d);
            for (k = 1; k <= n; k++) {
                var cap = k === n ? saldo : capFijo;
                saldo = round(saldo - cap, d);
                items.push({ tipo: 'cuota', orden: k, fecha: addMonthsIso(primer, k - 1), capital: cap, interes: round(cuota - cap, d), monto: cuota });
            }
        } else {
            var i = tasa / 12 / 100;
            cuota = round(i > 0 ? C * i / (1 - Math.pow(1 + i, -n)) : C / n, d);
            for (k = 1; k <= n; k++) {
                var interes = round(saldo * i, d);
                var ultima = k === n;
                var capital = ultima ? saldo : round(cuota - interes, d);
                saldo = round(saldo - capital, d);
                items.push({ tipo: 'cuota', orden: k, fecha: addMonthsIso(primer, k - 1), capital: capital, interes: interes, monto: ultima ? round(capital + interes, d) : cuota });
            }
        }
        for (k = 1; k <= nRef; k++) {
            items.push({ tipo: 'refuerzo', orden: k, fecha: addMonthsIso(primerRef, (k - 1) * cadaRef), capital: montoRef, interes: 0, monto: montoRef });
        }
        items.sort(function (a, b) {
            if (a.fecha !== b.fecha) return a.fecha < b.fecha ? -1 : 1;
            if (a.tipo !== b.tipo) return a.tipo === 'refuerzo' ? 1 : -1;
            return a.orden - b.orden;
        });

        var resto = P, totalInt = 0, rows = [];
        items.forEach(function (it) {
            resto = round(resto - it.capital, d);
            totalInt += it.interes;
            var ref = it.tipo === 'refuerzo';
            rows.push('<tr' + (ref ? ' class="row-refuerzo"' : '') + '><td>' + (ref ? it.orden + '° ref.' : it.orden) + '</td><td>' + dmy(it.fecha) +
                '</td><td class="num">' + fmt(it.capital, d) + '</td><td class="num">' + fmt(it.interes, d) +
                '</td><td class="num"><strong>' + fmt(it.monto, d) + '</strong></td><td class="num">' + fmt(Math.max(resto, 0), d) + '</td></tr>');
        });
        totalInt = round(totalInt, d);

        out('sum-cuota').textContent = fmt(cuota, d);
        out('sum-cuota-sub').textContent = n + ' cuotas mensuales'
            + (pactada > 0 ? ' · cuota pactada' : (tasa > 0 ? ' · ' + tasa + '% anual' : ' · sin interés'))
            + (nRef > 0 ? ' + ' + nRef + (nRef === 1 ? ' refuerzo' : ' refuerzos') + ' de ' + fmt(montoRef, d) : '');
        out('sum-intereses').textContent = fmt(totalInt, d);
        out('sum-total-cuotas').textContent = fmt(P + totalInt, d);
        out('sum-total-final').textContent = fmt(entrega + P + totalInt, d);
        body.innerHTML = rows.join('');
    }
    form.addEventListener('input', calcular);
    form.addEventListener('change', calcular);
    calcular();
})();
