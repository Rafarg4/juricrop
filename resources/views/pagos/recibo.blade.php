@php
    use App\Support\Moneda;
    $empresa = config('empresa');
    $m = fn ($x) => $venta->dinero($x, false);
    $chico = $ancho === 58;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Recibo N° {{ $pago->numeroRecibo() }} · {{ $empresa['nombre'] }}</title>
    <style>
        :root { --w: {{ $ancho }}mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9ecf2; color: #000; font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; -webkit-font-smoothing: antialiased; }

        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; align-items: center; gap: 8px; flex-wrap: wrap; padding: 12px; background: rgba(255,255,255,.92); border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; height: 34px; padding: 0 14px; border-radius: 9px; font: inherit; font-weight: 500; text-decoration: none; cursor: pointer; border: 1px solid #d5d9e2; background: #fff; color: #0f172a; }
        .toolbar button { border-color: transparent; color: #fff; background: linear-gradient(180deg, #5b52f0, #4f46e5); }
        .toolbar .on { border-color: #4f46e5; color: #4f46e5; background: #eef2ff; font-weight: 600; }

        .ticket { width: var(--w); margin: 24px auto; padding: {{ $chico ? '3mm 2.5mm' : '5mm 4mm' }}; background: #fff; box-shadow: 0 8px 30px -10px rgba(15,23,42,.3); font-size: {{ $chico ? '9.5px' : '11px' }}; line-height: 1.35; position: relative; overflow: hidden; }

        .center { text-align: center; }
        .empresa { font-size: 1.45em; font-weight: 800; letter-spacing: .02em; text-transform: uppercase; }
        .meta { font-size: .9em; }
        .titulo { margin: 2mm 0 1mm; font-size: 1.15em; font-weight: 800; letter-spacing: .12em; }
        .nro { font-size: 1.3em; font-weight: 800; }
        .sep { border: 0; border-top: 1px dashed #000; margin: 2.2mm 0; }
        .sep2 { border: 0; border-top: 2px solid #000; margin: 2.2mm 0; }
        .row { display: flex; justify-content: space-between; gap: 2mm; }
        .row .k { flex-shrink: 0; }
        .row .v { text-align: right; font-weight: 600; word-break: break-word; }
        .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .label { font-size: .82em; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; margin-bottom: .8mm; }
        .total { display: flex; justify-content: space-between; align-items: baseline; font-weight: 800; }
        .total .t { font-size: 1.1em; }
        .total .v { font-size: 1.6em; }
        .letras { margin-top: 1mm; font-size: .92em; font-style: italic; }
        .item { display: flex; justify-content: space-between; gap: 2mm; padding: .5mm 0; }
        .gracias { margin-top: 1mm; font-weight: 700; }
        .small { font-size: .85em; }
        .toolbar .danger, .toolbar button.danger { border-color: #fecdd3; color: #be123c; background: #fff1f2; }
        .toolbar form { margin: 0; }
        .flash { max-width: 520px; margin: 14px auto 0; padding: 10px 14px; border-radius: 10px; font-size: 13px; }
        .flash.ok { color: #065f46; background: #ecfdf5; border: 1px solid #a7f3d0; }
        .flash.err { color: #9f1239; background: #fff1f2; border: 1px solid #fecdd3; }

        /* Marca de agua de pago anulado */
        .marca { position: absolute; inset: 0; pointer-events: none; z-index: 2; display: flex; flex-direction: column; justify-content: space-around; align-items: center; overflow: hidden; }
        .marca span { transform: rotate(-30deg); font-size: {{ $chico ? '30px' : '40px' }}; font-weight: 900; letter-spacing: .14em; color: rgba(220, 38, 38, .28); border: 4px solid rgba(220, 38, 38, .28); border-radius: 6px; padding: 0 3mm; white-space: nowrap; }
        .aviso-anulado { margin-bottom: 2mm; padding: 1.5mm 2mm; border: 2px solid #000; text-align: center; font-weight: 800; letter-spacing: .06em; }
        .aviso-anulado .small { font-weight: 500; letter-spacing: 0; }
        .anulado-body .total .v, .anulado-body .item .num { text-decoration: line-through; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .ticket { margin: 0; box-shadow: none; }
        }
    </style>
    {{-- El alto de la página se ajusta al ticket (se calcula al cargar). --}}
    <style id="page-size">@page { size: {{ $ancho }}mm 200mm; margin: 0; }</style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('ventas.show', $venta) }}">← Volver</a>
    <a href="{{ route('pagos.recibo', $pago) }}" @class(['on' => ! $chico])>80 mm</a>
    <a href="{{ route('pagos.recibo', [$pago, 'ancho' => 58]) }}" @class(['on' => $chico])>58 mm</a>
    @if (! $pago->anulado() && auth()->user()->isAdmin())
        <form method="POST" action="{{ route('pagos.anular', $pago) }}" data-anular data-recibo="{{ $pago->numeroRecibo() }}" data-monto="{{ $venta->dinero($pago->total()) }}" data-cliente="{{ $venta->cliente->apellido }}, {{ $venta->cliente->nombre }}">
            @csrf
            <input type="hidden" name="motivo">
            <button type="submit" class="danger">Anular pago</button>
        </form>
    @endif
    <button type="button" onclick="window.print()">Imprimir / PDF</button>
</div>
@if (session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
@if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif

<div @class(['ticket', 'anulado-body' => $pago->anulado()]) id="ticket">
    @if ($pago->anulado())
        <div class="marca" aria-hidden="true"><span>ANULADO</span><span>ANULADO</span><span>ANULADO</span></div>
    @endif

    <div class="center">
        <div class="empresa">{{ $empresa['nombre'] }}</div>
        <div class="meta">
            @if ($empresa['ruc'])RUC: {{ $empresa['ruc'] }}<br>@endif
            @if ($empresa['direccion']){{ $empresa['direccion'] }}<br>@endif
            @if ($empresa['telefono'])Tel.: {{ $empresa['telefono'] }}<br>@endif
            @if ($empresa['email']){{ $empresa['email'] }}@endif
        </div>
        <hr class="sep">
        <div class="titulo">RECIBO DE PAGO</div>
        <div class="nro">N° {{ $pago->numeroRecibo() }}</div>
    </div>
    @if ($pago->anulado())
        <hr class="sep">
        <div class="aviso-anulado">
            PAGO ANULADO
            <div class="small">{{ $pago->anulado_at->format('d/m/Y') }}{{ $pago->anuladoPor ? ' · '.$pago->anuladoPor->name : '' }}@if ($pago->motivo_anulacion)<br>{{ $pago->motivo_anulacion }}@endif</div>
        </div>
    @endif

    <hr class="sep">
    <div class="row"><span class="k">Fecha:</span><span class="v num">{{ $pago->fecha->format('d/m/Y') }}</span></div>
    <div class="row"><span class="k">Cliente:</span><span class="v">{{ $venta->cliente->nombre_completo }}</span></div>
    <div class="row"><span class="k">Documento:</span><span class="v">{{ $venta->cliente->documento }}</span></div>
    <div class="row"><span class="k">Inmueble:</span><span class="v">Lote {{ $venta->lote }} · Manzana {{ $venta->manzana }}</span></div>

    <hr class="sep">
    <div class="label">Detalle</div>
    @foreach ($pago->cuotas as $c)
        @php $parcial = (float) $c->pivot->monto > 0 && (float) $c->pivot->monto < (float) $c->monto; @endphp
        @if ((float) $c->pivot->mora > 0)
            @php $pun = (float) $c->pivot->punitorio; @endphp
            <div class="item">
                <span>{{ $pun > 0 ? 'Int. moratorio' : 'Mora' }} {{ $c->esRefuerzo() ? $c->etiqueta() : 'cuota '.$c->orden }}<br><span class="small">Atraso desde {{ $c->fecha_vencimiento->format('d/m/Y') }}</span></span>
                <span class="num">{{ $m((float) $c->pivot->mora - $pun) }}</span>
            </div>
            @if ($pun > 0)
                <div class="item">
                    <span>Int. punitorio {{ $c->esRefuerzo() ? $c->etiqueta() : 'cuota '.$c->orden }}</span>
                    <span class="num">{{ $m($pun) }}</span>
                </div>
            @endif
        @endif
        @if ((float) $c->pivot->monto > 0)
            <div class="item">
                <span>{{ $c->esRefuerzo() ? ucfirst($c->etiqueta()) : 'Cuota '.$c->orden.'/'.$venta->cantidad_cuotas }}{{ $parcial ? ' (parcial)' : '' }}<br><span class="small">Vto. {{ $c->fecha_vencimiento->format('d/m/Y') }}</span></span>
                <span class="num">{{ $m($c->pivot->monto) }}</span>
            </div>
        @endif
    @endforeach

    @if ((float) $pago->mora > 0)
        <hr class="sep">
        <div class="row"><span class="k">Cuotas:</span><span class="v num">{{ $m($pago->monto) }}</span></div>
        @if ((float) $pago->punitorio > 0)
            <div class="row"><span class="k">Int. moratorio:</span><span class="v num">{{ $m($pago->moratorio()) }}</span></div>
            <div class="row"><span class="k">Int. punitorio:</span><span class="v num">{{ $m($pago->punitorio) }}</span></div>
        @else
            <div class="row"><span class="k">Mora:</span><span class="v num">{{ $m($pago->mora) }}</span></div>
        @endif
    @endif
    <hr class="sep2">
    <div class="total"><span class="t">TOTAL {{ Moneda::simbolo($venta->moneda) }}</span><span class="v num">{{ $m($pago->total()) }}</span></div>
    <div class="letras">Son: {{ \Illuminate\Support\Str::ucfirst(Moneda::enLetras($pago->total(), $venta->moneda)) }}.</div>
    @if ((float) $pago->mora_condonada > 0)
        <div class="small" style="margin-top:4px">Descuento de mora: {{ $m($pago->mora_condonada) }}@if ($pago->motivo_condonacion) — {{ $pago->motivo_condonacion }}@endif</div>
    @endif
    <hr class="sep2">

    <div class="row"><span class="k">Forma de pago:</span><span class="v">{{ $pago->medioNombre() }}</span></div>
    @if ($pago->banco)<div class="row"><span class="k">Banco:</span><span class="v">{{ $pago->banco }}</span></div>@endif
    @if ($pago->comprobante)<div class="row"><span class="k">Comprobante:</span><span class="v">{{ $pago->comprobante }}</span></div>@endif

    <hr class="sep">
    <div class="row"><span class="k">Saldo pendiente:</span><span class="v num">{{ $venta->dinero($saldo) }}</span></div>
    <div class="row"><span class="k">Cuotas pagadas:</span><span class="v num">{{ $cuotasPagadas }} de {{ $venta->cantidad_cuotas }}</span></div>
    @if ($proxima && ! $pago->anulado())
        <div class="row"><span class="k">Próximo vto.:</span><span class="v num">{{ $proxima->fecha_vencimiento->format('d/m/Y') }}</span></div>
    @endif

    @if ($pago->observacion)
        <hr class="sep">
        <div class="small"><strong>Obs.:</strong> {{ $pago->observacion }}</div>
    @endif


    <hr class="sep">
    <div class="center small">
        Atendido por: {{ $pago->registradoPor() ?? '—' }}<br>
        Emitido: {{ $pago->created_at->format('d/m/Y') }}
        @unless ($pago->anulado())<div class="gracias">¡Gracias por su pago!</div>@endunless
    </div>
</div>

<script>
    // Ajusta el alto del papel al contenido: el PDF sale del tamaño exacto del ticket.
    (function () {
        var t = document.getElementById('ticket');
        var mm = Math.ceil(t.offsetHeight * 25.4 / 96) + 2;
        document.getElementById('page-size').textContent = '@page { size: {{ $ancho }}mm ' + mm + 'mm; margin: 0; }';
    })();
</script>
@if (! $pago->anulado() && auth()->user()->isAdmin())
    @include('partials.modal-anular')
@endif
</body>
</html>
