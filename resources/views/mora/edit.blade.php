@extends('layouts.panel')

@php $num = fn ($v) => $v === null ? '' : (string) (0 + $v); @endphp

@section('title', 'Parámetros de mora')

@section('breadcrumb')
    <span class="hide-sm">Administración</span>
    <x-icon name="chevron-right" :size="14" class="hide-sm" />
    <span class="current">Parámetros de mora</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Parámetros de mora</h1>
            <p>Interés por atraso que se cobra sobre las cuotas vencidas.</p>
        </div>
    </div>

    @unless ($config['activa'])
        <div class="alert alert-info">
            <x-icon name="alert-circle" />
            <div>La mora está <strong>desactivada</strong>: no se calcula ni se cobra en ninguna venta hasta que la actives.</div>
        </div>
    @endunless

    <form method="POST" action="{{ route('mora.update') }}" class="card" id="mora-form">
        @csrf
        @method('PUT')

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="sliders" :size="16" /></span> Cálculo</h3>

            <label class="switch" style="margin-bottom:18px">
                <input type="checkbox" name="activa" value="1" @checked(old('activa', $config['activa']))>
                <span class="track"></span>
                Cobrar mora por atraso
            </label>

            <div class="form-row-3">
                <div class="field">
                    <label for="tasa">Mora sobre el saldo de la cuota</label>
                    <div class="input-suffix">
                        <input type="number" id="tasa" name="tasa" value="{{ old('tasa', $num($config['tasa'])) }}" required min="0" max="100" step="0.001" @class(['is-invalid' => $errors->has('tasa')])>
                        <span>%</span>
                    </div>
                    @error('tasa')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Se cobra una sola vez cuando la cuota vence, sin importar los días de atraso.</div>@enderror
                </div>
                <div class="field">
                    <label for="gracia">Días de gracia</label>
                    <div class="input-suffix">
                        <input type="number" id="gracia" name="gracia" value="{{ old('gracia', $config['gracia']) }}" required min="0" max="365" step="1" @class(['is-invalid' => $errors->has('gracia')])>
                        <span>días</span>
                    </div>
                    @error('gracia')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Si paga dentro de estos días, no hay mora.</div>@enderror
                </div>
                <div class="field">
                    <label for="tope">Tope <span class="optional">(opcional)</span></label>
                    <div class="input-suffix">
                        <input type="number" id="tope" name="tope" value="{{ old('tope', $num($config['tope'])) }}" min="0" max="1000" step="0.01" placeholder="Sin tope" @class(['is-invalid' => $errors->has('tope')])>
                        <span>%</span>
                    </div>
                    @error('tope')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Máximo de mora sobre el monto de la cuota.</div>@enderror
                </div>
            </div>

            <div class="form-row-3">
                <div class="field">
                    <label for="punitorio">Interés punitorio</label>
                    <div class="input-suffix">
                        <input type="number" id="punitorio" name="punitorio" value="{{ old('punitorio', $num($config['punitorio'])) }}" min="0" max="100" step="0.01" @class(['is-invalid' => $errors->has('punitorio')])>
                        <span>% del moratorio</span>
                    </div>
                    @error('punitorio')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Se suma al interés moratorio. 0 = sin punitorio.</div>@enderror
                </div>
            </div>

            <div class="mora-ejemplo">
                <x-icon name="calculator" :size="18" />
                <div>
                    <strong>Ejemplo:</strong> cuota de
                    <input type="number" id="ej-cuota" value="1500000" min="0" step="1" aria-label="Monto de la cuota">
                    con
                    <input type="number" id="ej-dias" value="20" min="0" step="1" aria-label="Días de atraso"> días de atraso
                    → <strong id="ej-resultado">—</strong>
                    <div class="muted" id="ej-detalle" style="font-size:12.5px;margin-top:2px"></div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm amber"><x-icon name="file-text" :size="16" /></span> Ventas</h3>
            <p class="text-2" style="margin:0 0 12px;font-size:14px">
                Cada venta guarda sus propias condiciones de mora al crearse, así un cambio aquí no altera contratos ya firmados.
                Hoy {{ $conMora }} de {{ $activas }} {{ $activas === 1 ? 'venta activa tiene' : 'ventas activas tienen' }} mora configurada.
            </p>
            <label class="checkbox">
                <input type="checkbox" name="aplicar_existentes" value="1" @checked(old('aplicar_existentes'))>
                Aplicar también estas condiciones a {{ $activas === 1 ? 'la venta activa' : "las {$activas} ventas activas" }}
            </label>
        </div>

        <div class="card-foot">
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" :size="16" /> Guardar parámetros</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            var $ = function (id) { return document.getElementById(id); };
            var fmt = function (x) { return new Intl.NumberFormat('de-DE', { maximumFractionDigits: 2 }).format(x); };
            function calc() {
                var tasa = parseFloat($('tasa').value) || 0, gracia = parseInt($('gracia').value, 10) || 0,
                    tope = parseFloat($('tope').value) || 0, cuota = parseFloat($('ej-cuota').value) || 0,
                    punitorio = parseFloat($('punitorio').value) || 0,
                    dias = parseInt($('ej-dias').value, 10) || 0;
                var cobrables = Math.max(dias - gracia, 0);
                var mora = cobrables > 0 ? cuota * tasa / 100 : 0;
                var topado = tope > 0 && mora > cuota * tope / 100;
                if (topado) mora = cuota * tope / 100;
                var pun = mora * punitorio / 100;
                $('ej-resultado').textContent = 'recargo de ' + fmt(Math.round((mora + pun) * 100) / 100)
                    + (punitorio > 0 ? ' (moratorio ' + fmt(Math.round(mora * 100) / 100) + ' + punitorio ' + fmt(Math.round(pun * 100) / 100) + ')' : '');
                $('ej-detalle').textContent = cobrables === 0
                    ? 'Dentro de los días de gracia: no se cobra mora.'
                    : fmt(tasa) + '% del saldo de la cuota, una sola vez' + (topado ? ' (limitado por el tope de ' + fmt(tope) + '%)' : '');
            }
            ['tasa', 'gracia', 'tope', 'punitorio', 'ej-cuota', 'ej-dias'].forEach(function (id) { $(id).addEventListener('input', calc); });
            calc();
        })();
    </script>
@endpush
