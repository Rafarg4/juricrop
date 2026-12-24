@extends('layouts.panel')

@php
    use App\Models\Liquidacion;
    use App\Support\Moneda;
    $filasPagos = old('pagos', [['concepto' => '', 'moneda' => $venta?->moneda ?? 'USD', 'importe' => '', 'tipo_cambio' => '']]);
    if ($filasPagos === []) {
        $filasPagos = [['concepto' => '', 'moneda' => $venta?->moneda ?? 'USD', 'importe' => '', 'tipo_cambio' => '']];
    }
@endphp

@section('title', 'Nueva liquidación')

@section('breadcrumb')
    <a href="{{ route('liquidaciones.index') }}">Liquidación</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">Nueva</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Nueva liquidación</h1>
            <p>Elegí la venta: todas sus cuotas impagas se dan por vencidas (decaimiento de plazos) y se calcula el interés moratorio y el punitorio.</p>
        </div>
    </div>

    @if (! $venta)
        <div class="card">
            <form method="GET" action="{{ route('liquidaciones.create') }}" class="toolbar" id="liq-buscar" data-url="{{ route('liquidaciones.buscar') }}">
                <div class="input-icon">
                    <x-icon name="search" :size="16" />
                    <input type="text" name="q" value="{{ $search }}" placeholder="Escribí el cliente, documento, lote o manzana..." autofocus autocomplete="off">
                    <span class="buscando" hidden><span class="cargando-spinner sm"></span></span>
                </div>
                <noscript><button type="submit" class="btn">Buscar</button></noscript>
            </form>

            <div id="liq-resultados" aria-live="polite">
                @include('liquidaciones._resultados')
            </div>
        </div>
    @else
        @php $c = $venta->cliente; @endphp
        <div class="card liq-resumen" style="margin-bottom:14px">
            <div class="liq-resumen-head">
                <div class="cell-main">
                    <div class="avatar sky">{{ mb_strtoupper(mb_substr($c->nombre, 0, 1).mb_substr($c->apellido, 0, 1)) }}</div>
                    <div>
                        <div class="title">{{ $c->apellido }}, {{ $c->nombre }}</div>
                        <div class="sub">Doc. {{ $c->documento }}{{ $c->telefono ? ' · Tel. '.$c->telefono : '' }} · Lote {{ $venta->lote }} · Mz {{ $venta->manzana }}{{ $venta->superficie ? ' · '.rtrim(rtrim(number_format($venta->superficie, 2, ',', '.'), '0'), ',').' m²' : '' }}</div>
                    </div>
                </div>
                <div class="liq-resumen-links">
                    <a href="{{ route('ventas.show', $venta) }}" class="btn btn-sm">Ver ficha</a>
                    <a href="{{ route('liquidaciones.create') }}" class="btn btn-sm btn-ghost" data-cargando><x-icon name="search" :size="14" /> Otra venta</a>
                </div>
            </div>
            <div class="liq-resumen-datos">
                <div><span>Precio</span><strong>{{ $venta->dinero($venta->precio_total) }}</strong></div>
                <div><span>Pagadas</span><strong>{{ $resumen['pagadas'] }} de {{ $resumen['cuotas'] }}</strong></div>
                <div><span>Vencidas</span><strong @class(['text-danger' => $resumen['vencidas'] > 0])>{{ $resumen['vencidas'] }}</strong></div>
                <div><span>Saldo de cuotas</span><strong>{{ $venta->dinero($resumen['saldo']) }}</strong></div>
                <div><span>Último pago</span><strong>{{ $resumen['ultimoPago'] ? \Illuminate\Support\Carbon::parse($resumen['ultimoPago'])->format('d/m/Y') : '—' }}</strong></div>
            </div>
        </div>

        <form method="POST" action="{{ route('liquidaciones.store') }}" class="card" id="liq-form" data-cargando="Guardando la liquidación…"
              data-confirm-tipo="primario" data-confirm-titulo="Guardar liquidación" data-confirm-boton="Guardar y dar de baja"
              data-confirm="La venta de {{ $c->apellido }}, {{ $c->nombre }} (Mz {{ $venta->manzana }}, lote {{ $venta->lote }}) quedará de baja y no se podrán registrar más pagos en ella."
              data-moneda="{{ $venta->moneda }}" data-dec="{{ $venta->decimales() }}" data-sym="{{ Moneda::simbolo($venta->moneda) }}"
              data-capital="{{ json_encode(array_column($capital, 'importe')) }}"
              data-pagos-sistema="{{ array_sum(array_column($pagosSistema, 'equivalente')) }}">
            @csrf
            <input type="hidden" name="venta_id" value="{{ $venta->id }}">

            <div class="form-section">
                <h3 class="form-section-title"><span class="icon-chip sm green"><x-icon name="dollar" :size="16" /></span> Pagos recibidos</h3>
                <div class="table-wrap">
                    <table class="table-sm">
                        <thead>
                        <tr><th>Concepto</th><th style="width:150px">Moneda</th><th style="width:170px">Importe recibido</th><th style="width:140px">Tipo de cambio</th><th class="num" style="width:150px">Equivalente {{ $venta->moneda }}</th><th style="width:40px"></th></tr>
                        </thead>
                        <tbody>
                        @forelse ($pagosSistema as $p)
                            <tr>
                                <td>{{ $p['concepto'] }}</td>
                                <td>{{ Moneda::LISTA[$p['moneda']]['nombre'] }}</td>
                                <td class="num">{{ Moneda::format($p['importe'], $p['moneda']) }}</td>
                                <td class="num">—</td>
                                <td class="num">{{ $venta->dinero($p['equivalente']) }}</td>
                                <td></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">La venta no tiene pagos registrados en el sistema.</td></tr>
                        @endforelse
                        <tr class="liq-sep"><td colspan="6"><span class="optional">Otros pagos recibidos que no están cargados en Pagos (opcional):</span></td></tr>
                        </tbody>
                        <tbody id="pagos-body">
                        @foreach ($filasPagos as $i => $p)
                            <tr data-pago>
                                <td><input type="text" name="pagos[{{ $i }}][concepto]" value="{{ $p['concepto'] ?? '' }}" maxlength="120" placeholder="Ej.: Pago en dólares"></td>
                                <td>
                                    <select name="pagos[{{ $i }}][moneda]" data-moneda>
                                        @foreach (Moneda::LISTA as $cod => $m)
                                            <option value="{{ $cod }}" @selected(($p['moneda'] ?? $venta->moneda) === $cod)>{{ $m['nombre'] }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="pagos[{{ $i }}][importe]" value="{{ $p['importe'] ?? '' }}" min="0" step="any" data-importe @class(['is-invalid' => $errors->has("pagos.$i.importe")])></td>
                                <td><input type="number" name="pagos[{{ $i }}][tipo_cambio]" value="{{ $p['tipo_cambio'] ?? '' }}" min="0" step="any" data-tc placeholder="Gs. por US$" @class(['is-invalid' => $errors->has("pagos.$i.tipo_cambio")])></td>
                                <td class="num" data-equiv>—</td>
                                <td><button type="button" class="btn-icon danger" data-quitar title="Quitar" aria-label="Quitar"><x-icon name="trash" :size="15" /></button></td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3"><button type="button" class="btn btn-sm" id="agregar-pago"><x-icon name="plus" :size="14" /> Agregar otro pago</button></td>
                            <td class="num"><strong>TOTAL RECIBIDO</strong></td>
                            <td class="num"><strong id="pagos-total">—</strong></td>
                            <td></td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
                @foreach ($errors->get('pagos.*') as $msgs)
                    <div class="field"><div class="error"><x-icon name="alert-circle" :size="14" /> {{ $msgs[0] }}</div></div>
                @endforeach
            </div>

            <div class="form-section">
                <h3 class="form-section-title"><span class="icon-chip sm amber"><x-icon name="calculator" :size="16" /></span> Obligación total por decaimiento de plazos</h3>
                <div class="table-wrap">
                    <table class="table-sm">
                        <thead><tr><th>Concepto</th><th class="num" style="width:200px">Importe</th></tr></thead>
                        <tbody>
                        @foreach ($capital as $linea)
                            <tr><td>{{ $linea['concepto'] }}</td><td class="num">{{ $venta->dinero($linea['importe']) }}</td></tr>
                        @endforeach
                        <tr><td><strong>{{ mb_strtoupper($tituloCapital) }}</strong></td><td class="num"><strong data-r="capital">—</strong></td></tr>
                        <tr><td>Pagos recibidos e imputados</td><td class="num" data-r="pagos">—</td></tr>
                        <tr><td><strong>CAPITAL PENDIENTE</strong></td><td class="num"><strong data-r="pendiente">—</strong></td></tr>
                        <tr><td>Interés moratorio (<span data-r="tasa"></span>% anual, <span data-r="periodo"></span>)</td><td class="num" data-r="moratorio">—</td></tr>
                        <tr><td>Interés punitorio (<span data-r="pun"></span>% del moratorio)</td><td class="num" data-r="punitorio">—</td></tr>
                        <tr><td><strong>TOTAL INTERESES</strong></td><td class="num"><strong data-r="intereses">—</strong></td></tr>
                        </tbody>
                        <tfoot><tr><td><strong>SALDO TOTAL PENDIENTE AL <span data-r="fecha"></span></strong></td><td class="num"><strong data-r="saldo" style="font-size:15px">—</strong></td></tr></tfoot>
                    </table>
                </div>
            </div>

            <div class="form-section">
                <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="sliders" :size="16" /></span> Condiciones</h3>
                <div class="form-row-3">
                    <div class="field">
                        <label for="tipo">Tipo</label>
                        <select id="tipo" name="tipo" required>
                            @foreach (Liquidacion::TIPOS as $k => $t)
                                <option value="{{ $k }}" @selected(old('tipo', 'cancelacion') === $k)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="fecha">Liquidación al</label>
                        <input type="date" id="fecha" name="fecha" value="{{ old('fecha', today()->toDateString()) }}" required @class(['is-invalid' => $errors->has('fecha')])>
                        @error('fecha')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="fecha_desde">Interés desde</label>
                        <input type="date" id="fecha_desde" name="fecha_desde" value="{{ old('fecha_desde', $desde->toDateString()) }}" required @class(['is-invalid' => $errors->has('fecha_desde')])>
                        @error('fecha_desde')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else
                            <div class="help">Vencimiento de la primera cuota impaga.</div>
                        @enderror
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="tasa_moratorio">Interés moratorio</label>
                        <div class="input-suffix">
                            <input type="number" id="tasa_moratorio" name="tasa_moratorio" value="{{ old('tasa_moratorio', 0 + $venta->mora_tasa) }}" required min="0" max="100" step="0.001" @class(['is-invalid' => $errors->has('tasa_moratorio')])>
                            <span>% anual</span>
                        </div>
                        @error('tasa_moratorio')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="tasa_punitorio">Interés punitorio</label>
                        <div class="input-suffix">
                            <input type="number" id="tasa_punitorio" name="tasa_punitorio" value="{{ old('tasa_punitorio', 0 + $venta->mora_punitorio) }}" required min="0" max="100" step="0.01" @class(['is-invalid' => $errors->has('tasa_punitorio')])>
                            <span>% del moratorio</span>
                        </div>
                        @error('tasa_punitorio')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="field">
                    <label for="observaciones">Observaciones <span class="optional">(opcional, salen en el PDF)</span></label>
                    <textarea id="observaciones" name="observaciones" rows="3" maxlength="5000">{{ old('observaciones') }}</textarea>
                </div>
            </div>

            <div class="card-foot">
                <a href="{{ route('liquidaciones.index') }}" class="btn">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <x-icon name="check-circle" :size="16" /> Guardar liquidación y dar de baja la venta
                </button>
            </div>
        </form>

        <template id="pago-template">
            <tr data-pago>
                <td><input type="text" data-name="concepto" maxlength="120" placeholder="Ej.: Transferencia en guaraníes"></td>
                <td>
                    <select data-name="moneda" data-moneda>
                        @foreach (Moneda::LISTA as $cod => $m)
                            <option value="{{ $cod }}" @selected($venta->moneda === $cod)>{{ $m['nombre'] }}</option>
                        @endforeach
                    </select>
                </td>
                <td><input type="number" data-name="importe" min="0" step="any" data-importe></td>
                <td><input type="number" data-name="tipo_cambio" min="0" step="any" data-tc placeholder="Gs. por US$"></td>
                <td class="num" data-equiv>—</td>
                <td><button type="button" class="btn-icon danger" data-quitar title="Quitar" aria-label="Quitar"><x-icon name="trash" :size="15" /></button></td>
            </tr>
        </template>
    @endif
@endsection

@if (! $venta)
@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('liq-buscar');
            var input = form.querySelector('input[name=q]');
            var caja = document.getElementById('liq-resultados');
            var spinner = form.querySelector('.buscando');
            var timer, pedido = 0;

            function buscar() {
                var q = input.value.trim();
                var n = ++pedido;
                spinner.hidden = false;
                fetch(form.dataset.url + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.text(); })
                    .then(function (html) {
                        if (n !== pedido) return; // llegó una respuesta vieja
                        caja.innerHTML = html;
                        history.replaceState(null, '', q ? '?q=' + encodeURIComponent(q) : location.pathname);
                    })
                    .finally(function () { if (n === pedido) spinner.hidden = true; });
            }
            input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(buscar, 250); });
            form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); buscar(); });
        })();
    </script>
@endpush
@endif

@if ($venta)
@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('liq-form');
            var body = document.getElementById('pagos-body');
            var moneda = form.dataset.moneda, dec = parseInt(form.dataset.dec, 10) || 0, sym = form.dataset.sym;
            var capital = JSON.parse(form.dataset.capital).reduce(function (a, b) { return a + b; }, 0);
            var siguiente = body.querySelectorAll('[data-pago]').length;
            var $ = function (id) { return document.getElementById(id); };

            function red(x, d) { var f = Math.pow(10, d === undefined ? dec : d); return Math.round((x + Number.EPSILON) * f) / f; }
            function fmt(x) { return sym + ' ' + new Intl.NumberFormat('de-DE', { minimumFractionDigits: dec, maximumFractionDigits: dec }).format(x); }
            function fecha(s) { var p = s.split('-'); return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : '—'; }
            function set(k, v) { form.querySelectorAll('[data-r="' + k + '"]').forEach(function (el) { el.textContent = v; }); }

            function calcular() {
                var pagos = 0;
                body.querySelectorAll('[data-pago]').forEach(function (tr) {
                    var m = tr.querySelector('[data-moneda]').value;
                    var imp = parseFloat(tr.querySelector('[data-importe]').value) || 0;
                    var tcIn = tr.querySelector('[data-tc]');
                    var tc = parseFloat(tcIn.value) || 0;
                    tcIn.disabled = m === moneda;
                    var eq = m === moneda ? red(imp) : (tc > 0 ? red(moneda === 'PYG' ? imp * tc : imp / tc) : 0);
                    pagos += eq;
                    tr.querySelector('[data-equiv]').textContent = imp ? fmt(eq) : '—';
                });
                pagos = red(pagos + (parseFloat(form.dataset.pagosSistema) || 0));

                var desde = $('fecha_desde').value, hasta = $('fecha').value;
                var dias = desde && hasta ? Math.max(Math.round((Date.parse(hasta) - Date.parse(desde)) / 86400000), 0) : 0;
                var tasa = parseFloat($('tasa_moratorio').value) || 0, pun = parseFloat($('tasa_punitorio').value) || 0;
                var pendiente = red(Math.max(red(capital) - pagos, 0));
                var moratorio = red(pendiente * tasa / 100 * dias / 365);
                var punit = red(moratorio * pun / 100);
                var periodo = fecha(desde) + ' al ' + fecha(hasta);

                $('pagos-total').textContent = fmt(pagos);
                set('capital', fmt(red(capital)));
                set('pagos', fmt(pagos));
                set('pendiente', fmt(pendiente));
                set('tasa', String(tasa).replace('.', ','));
                set('pun', String(pun).replace('.', ','));
                set('periodo', 'período ' + periodo);
                set('moratorio', fmt(moratorio));
                set('punitorio', fmt(punit));
                set('intereses', fmt(red(moratorio + punit)));
                set('fecha', fecha(hasta));
                set('saldo', fmt(red(pendiente + moratorio + punit)));
            }

            $('agregar-pago').addEventListener('click', function () {
                var fila = $('pago-template').content.firstElementChild.cloneNode(true);
                fila.querySelectorAll('[data-name]').forEach(function (el) { el.name = 'pagos[' + siguiente + '][' + el.dataset.name + ']'; });
                siguiente++;
                body.appendChild(fila);
                fila.querySelector('input').focus();
                calcular();
            });
            body.addEventListener('click', function (e) {
                var b = e.target.closest('[data-quitar]');
                if (!b) return;
                var tr = b.closest('tr');
                if (body.children.length > 1) { tr.remove(); } else { tr.querySelectorAll('input').forEach(function (i) { i.value = ''; }); }
                calcular();
            });
            form.addEventListener('input', calcular);
            form.addEventListener('change', calcular);
            calcular();
        })();
    </script>
@endpush
@endif
