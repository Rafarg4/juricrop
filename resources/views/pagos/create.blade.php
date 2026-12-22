@extends('layouts.panel')

@php
    $dec = $venta->decimales();
    $cuotasCol = collect($cuotasJs);
    $saldoTotal = round($cuotasCol->sum('saldo'), $dec);
    $moraTotal = round($cuotasCol->sum('mora'), $dec);
    $punitorioTotal = round($cuotasCol->sum('pun'), $dec);
    $desgloseMora = $punitorioTotal > 0
        ? ': interés moratorio '.$venta->dinero($moraTotal - $punitorioTotal).' + interés punitorio '.$venta->dinero($punitorioTotal)
        : '';
    $vencido = round($cuotasCol->where('vencida', true)->sum(fn ($c) => $c['saldo'] + $c['mora']), $dec);
    $proxima = $cuotasCol->first();
    $proximaTotal = $proxima ? round($proxima['saldo'] + $proxima['mora'], $dec) : null;
    $sym = \App\Support\Moneda::simbolo($venta->moneda);
    $puedeCondonar = $moraAplica && auth()->user()->isAdmin();
@endphp

@section('title', 'Registrar pago')

@section('breadcrumb')
    <a href="{{ route('ventas.index') }}" class="hide-sm">Ventas de lotes</a>
    <x-icon name="chevron-right" :size="14" class="hide-sm" />
    <a href="{{ route('ventas.show', $venta) }}">Lote {{ $venta->lote }} · Mz {{ $venta->manzana }}</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">Registrar pago</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Registrar pago</h1>
            <p>{{ $venta->cliente->apellido }}, {{ $venta->cliente->nombre }} — Lote {{ $venta->lote }}, Manzana {{ $venta->manzana }}</p>
        </div>
    </div>

    @if ($moraTotal > 0)
        <div class="alert alert-error">
            <x-icon name="clock" />
            <div>Esta venta tiene <strong>{{ $venta->dinero($moraTotal) }}</strong> de mora por atraso{{ $desgloseMora }} ({{ $venta->condicionesMora() }}). Se cobra antes que la cuota.</div>
        </div>
    @endif

    <form method="POST" action="{{ route('pagos.store', $venta) }}" id="pago-form"
          data-dec="{{ $dec }}" data-sym="{{ $sym }}" data-cuotas='@json($cuotasJs)'
          data-mora-url="{{ route('pagos.mora', $venta) }}">
        @csrf
        <div class="venta-layout">
            <div>
                <div class="card">
                    <div class="form-section pago-form">
                        <div class="pago-row-1">
                            <div class="field">
                                <label for="monto">Monto recibido @if ($moraAplica)<span class="optional">(mora + cuotas)</span>@endif</label>
                                <div class="input-icon">
                                    <span class="icon" style="font-size:13px;font-weight:600">{{ $sym }}</span>
                                    <input type="number" id="monto" name="monto" value="{{ old('monto', $proximaTotal !== null ? 0 + $proximaTotal : '') }}"
                                           required min="0" step="{{ $dec ? '0.01' : '1' }}" autofocus style="padding-left:52px"
                                           @class(['input-lg', 'is-invalid' => $errors->has('monto')])>
                                </div>
                                @error('monto')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="fecha">Fecha del pago</label>
                                <input type="date" id="fecha" name="fecha" value="{{ old('fecha', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required @class(['input-lg-h', 'is-invalid' => $errors->has('fecha')])>
                                @error('fecha')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="medio">Medio de pago</label>
                                <select id="medio" name="medio" required class="input-lg-h">
                                    @foreach (\App\Models\Pago::MEDIOS as $k => $label)
                                        <option value="{{ $k }}" @selected(old('medio', 'deposito') === $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="quick-fill pago-atajos" id="quick-fill">
                            <button type="button" class="pill" data-fill="proxima"></button>
                            <button type="button" class="pill pill-red" data-fill="vencido"></button>
                            <button type="button" class="pill" data-fill="total"></button>
                            @if ($puedeCondonar)
                                <button type="button" class="pill pill-link" id="condonar-toggle" aria-expanded="false"><x-icon name="percent" :size="13" /> Descuento de mora</button>
                            @endif
                        </div>
                        @if ($moraAplica)<div class="help" style="margin:6px 0 0">La mora se calcula a la fecha del pago.</div>@endif

                        @if ($puedeCondonar)
                            @php $abrirDescuento = (float) old('condonar', 0) > 0 || $errors->has('condonar'); @endphp
                            <div class="pago-descuento" id="condonar-section" @if (! $abrirDescuento) hidden @endif>
                                <div class="field">
                                    <label for="condonar">Descuento</label>
                                    <div class="input-icon">
                                        <span class="icon" style="font-size:13px;font-weight:600">{{ $sym }}</span>
                                        <input type="number" id="condonar" name="condonar" value="{{ old('condonar', 0) }}" min="0" step="{{ $dec ? '0.01' : '1' }}" style="padding-left:52px" @class(['is-invalid' => $errors->has('condonar')])>
                                    </div>
                                    @error('condonar')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                                </div>
                                <div class="field">
                                    <label for="motivo_condonacion">Motivo <span class="optional">(opcional)</span></label>
                                    <input type="text" id="motivo_condonacion" name="motivo_condonacion" value="{{ old('motivo_condonacion') }}" maxlength="255" placeholder="Ej.: acuerdo con el cliente">
                                </div>
                                <div class="field pago-descuento-btn">
                                    <button type="button" class="btn btn-sm" id="condonar-todo">Descontar toda la mora</button>
                                </div>
                            </div>
                        @endif

                        <div class="pago-row-2">
                            <div class="field">
                                <label for="banco">Banco <span class="optional">(opcional)</span></label>
                                <input type="text" id="banco" name="banco" value="{{ old('banco') }}" maxlength="60" list="bancos" autocomplete="off">
                                <datalist id="bancos">@foreach ($bancos as $b)<option value="{{ $b }}">@endforeach</datalist>
                            </div>
                            <div class="field">
                                <label for="comprobante">N° comprobante <span class="optional">(opcional)</span></label>
                                <input type="text" id="comprobante" name="comprobante" value="{{ old('comprobante') }}" maxlength="60" placeholder="Depósito, cheque…">
                            </div>
                            <div class="field">
                                <label for="observacion">Observación <span class="optional">(opcional)</span></label>
                                <input type="text" id="observacion" name="observacion" value="{{ old('observacion') }}" maxlength="255" placeholder="Ej.: recibo manual 113">
                            </div>
                        </div>
                    </div>

                    <div class="card-foot">
                        <a href="{{ route('ventas.show', $venta) }}" class="btn">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><x-icon name="check-circle" :size="16" /> Registrar pago</button>
                    </div>
                </div>
            </div>

            <aside class="venta-side">
                <div class="card pago-side">
                    <div class="card-head">
                        <span class="icon-chip sm"><x-icon name="list" :size="16" /></span>
                        <div><h2>Cómo se aplicará</h2><p>Primero la mora, luego la cuota, desde la más antigua.</p></div>
                    </div>
                    <div class="preview-scroll">
                        <table class="table-sm">
                            <thead><tr><th>Cuota pendiente</th><th class="num">Se aplica</th></tr></thead>
                            <tbody id="aplica-body"></tbody>
                        </table>
                    </div>
                    <div class="card-body pago-totales">
                        <ul class="summary">
                            <li><span>Saldo de cuotas</span><strong id="res-saldo-actual">{{ $venta->dinero($saldoTotal) }}</strong></li>
                            <li id="li-mora" @style(['display:none' => ! $moraAplica])><span>Mora pendiente</span><strong id="res-mora" style="color:var(--danger)">—</strong></li>
                            <li id="li-punitorio" style="display:none"><span>incl. interés punitorio</span><strong id="res-punitorio">—</strong></li>
                            <li id="li-condonado" style="display:none"><span>Descuento de mora</span><strong id="res-condonado">—</strong></li>
                            <li><span>Este pago</span><strong id="res-pago">—</strong></li>
                            <li class="total"><span>Saldo después</span><strong id="res-saldo">—</strong></li>
                        </ul>
                        <div id="res-error" class="field" style="display:none"><div class="error"><x-icon name="alert-circle" :size="14" /> <span id="res-error-txt">El monto supera lo adeudado.</span></div></div>
                    </div>
                </div>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/pagos.js') }}?v={{ filemtime(public_path('js/pagos.js')) }}" defer></script>
@endpush
