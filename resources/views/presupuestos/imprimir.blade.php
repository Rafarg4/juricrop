@php
    use App\Support\Moneda;
    $empresa = config('empresa');
    $p = $presupuesto;
    $c = $p->cliente;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    {{-- El título es el nombre sugerido del PDF al guardarlo. --}}
    <title>Presupuesto {{ $p->numero() }} - {{ $c->apellido }} {{ $c->nombre }}</title>
    <style>
        @page { size: A4; margin: 16mm 15mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9ecf2; color: #0f172a; font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 12.5px; line-height: 1.45; -webkit-font-smoothing: antialiased; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 8px; padding: 12px; background: rgba(255,255,255,.92); border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; height: 34px; padding: 0 14px; border-radius: 9px; font: inherit; font-weight: 500; text-decoration: none; cursor: pointer; border: 1px solid #d5d9e2; background: #fff; color: #0f172a; }
        .toolbar button { border-color: transparent; color: #fff; background: linear-gradient(180deg, #e08a1e, #d97706); }
        .hoja { width: 210mm; min-height: 297mm; margin: 24px auto; padding: 16mm 15mm; background: #fff; box-shadow: 0 8px 30px -10px rgba(15,23,42,.3); }
        .cabecera { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 14px; border-bottom: 3px solid #d97706; }
        .empresa { font-size: 20px; font-weight: 800; letter-spacing: .01em; }
        .empresa small { display: block; font-size: 12px; font-weight: 600; color: #d97706; letter-spacing: .08em; text-transform: uppercase; }
        .meta { margin-top: 6px; color: #475569; font-size: 11.5px; }
        .doc { text-align: right; }
        .doc .tipo { font-size: 22px; font-weight: 800; letter-spacing: .1em; }
        .doc .nro { font-size: 15px; font-weight: 700; color: #d97706; }
        .doc .fechas { margin-top: 6px; color: #475569; font-size: 11.5px; }
        .bloques { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 18px 0; }
        .bloque { padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; }
        .bloque .k { font-size: 10.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #64748b; margin-bottom: 4px; }
        .bloque .v { font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 10.5px; letter-spacing: .06em; text-transform: uppercase; color: #fff; background: #334155; padding: 8px 10px; }
        td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .totales { display: flex; justify-content: flex-end; margin-top: 10px; }
        .totales .caja { min-width: 260px; padding: 10px 14px; border: 2px solid #0f172a; border-radius: 8px; display: flex; justify-content: space-between; gap: 20px; font-size: 15px; font-weight: 800; }
        .letras { text-align: right; margin-top: 6px; font-style: italic; color: #475569; }
        .obs { margin-top: 20px; padding: 12px 14px; background: #fffbeb; border-left: 3px solid #d97706; border-radius: 4px; white-space: pre-line; }
        .obs .k { font-weight: 700; margin-bottom: 4px; }
        .pie { margin-top: 50px; display: flex; justify-content: space-between; gap: 30px; align-items: flex-end; }
        .firma { width: 220px; text-align: center; border-top: 1px solid #0f172a; padding-top: 6px; font-size: 11.5px; }
        .validez { color: #475569; font-size: 11.5px; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .hoja { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr:nth-child(even) td, .obs { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('presupuestos.show', $p) }}">← Volver</a>
    <button type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
</div>

<div class="hoja">
    <div class="cabecera">
        <div>
            <div class="empresa">{{ $empresa['nombre'] }}<small>Estudio Jurídico</small></div>
            <div class="meta">
                @if ($empresa['ruc'])RUC: {{ $empresa['ruc'] }}<br>@endif
                @if ($empresa['direccion']){{ $empresa['direccion'] }}<br>@endif
                @if ($empresa['telefono'])Tel.: {{ $empresa['telefono'] }}@endif
                @if ($empresa['email'])@if ($empresa['telefono']) · @endif{{ $empresa['email'] }}@endif
            </div>
        </div>
        <div class="doc">
            <div class="tipo">PRESUPUESTO</div>
            <div class="nro">N° {{ $p->numero() }}</div>
            <div class="fechas">
                Fecha: {{ $p->fecha->format('d/m/Y') }}<br>
                Válido hasta: {{ $p->validoHasta()->format('d/m/Y') }}
            </div>
        </div>
    </div>

    <div class="bloques">
        <div class="bloque">
            <div class="k">Cliente</div>
            <div class="v">{{ $c->nombre_completo }}</div>
            <div>Documento: {{ $c->documento }}</div>
            @if ($c->telefono)<div>Tel.: {{ $c->telefono }}</div>@endif
            @if ($c->direccion)<div>{{ $c->direccion }}</div>@endif
        </div>
        <div class="bloque">
            <div class="k">Asunto</div>
            <div class="v">{{ $p->asunto }}</div>
        </div>
    </div>

    <table>
        <thead><tr><th style="width:52%">Descripción</th><th class="num">Cantidad</th><th class="num">Precio unitario</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        @foreach ($p->items as $item)
            <tr>
                <td>{{ $item->descripcion }}</td>
                <td class="num">{{ $item->cantidadTexto() }}</td>
                <td class="num">{{ $p->dinero($item->precio) }}</td>
                <td class="num">{{ $p->dinero($item->subtotal) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="totales"><div class="caja"><span>TOTAL</span><span class="num">{{ $p->dinero($p->total) }}</span></div></div>
    <div class="letras">Son: {{ \Illuminate\Support\Str::ucfirst(Moneda::enLetras($p->total, $p->moneda)) }}.</div>

    @if ($p->observaciones)
        <div class="obs"><div class="k">Observaciones</div>{{ $p->observaciones }}</div>
    @endif

    <div class="pie">
        <div class="validez">Presupuesto válido por {{ $p->validez_dias }} días desde su emisión.</div>
        <div class="firma">{{ $p->user?->name ?? $empresa['nombre'] }}<br>{{ $empresa['nombre'] }}</div>
    </div>
</div>
</body>
</html>
