@php
    use App\Models\Liquidacion;
    $empresa = config('empresa');
    $v = $l->venta;
    $c = $v->cliente;
    $tituloCap = $l->tituloCapital();
    $rangoCuotas = str_contains($tituloCap, 'N.º') ? ' '.mb_substr($tituloCap, mb_strpos($tituloCap, 'N.º')) : '';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    {{-- El título es el nombre sugerido del PDF al guardarlo. --}}
    <title>Liquidacion {{ $l->numero() }} - {{ $c->apellido }} {{ $c->nombre }}</title>
    <style>
        @page { size: A4; margin: 16mm 15mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9ecf2; color: #0f172a; font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 12.5px; line-height: 1.45; -webkit-font-smoothing: antialiased; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 8px; padding: 12px; background: rgba(255,255,255,.92); border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; height: 34px; padding: 0 14px; border-radius: 9px; font: inherit; font-weight: 500; text-decoration: none; cursor: pointer; border: 1px solid #d5d9e2; background: #fff; color: #0f172a; }
        .toolbar button { border-color: transparent; color: #fff; background: linear-gradient(180deg, #e08a1e, #d97706); }
        .hoja { width: 210mm; min-height: 297mm; margin: 24px auto; padding: 16mm 15mm; background: #fff; box-shadow: 0 8px 30px -10px rgba(15,23,42,.3); }
        .cabecera { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 12px; border-bottom: 3px solid #d97706; }
        .empresa { font-size: 18px; font-weight: 800; }
        .empresa small { display: block; font-size: 11.5px; font-weight: 600; color: #d97706; letter-spacing: .08em; text-transform: uppercase; }
        .doc { text-align: right; font-size: 11.5px; color: #475569; }
        .doc .nro { font-size: 15px; font-weight: 700; color: #d97706; }
        h1 { font-size: 15px; margin: 18px 0 2px; text-transform: uppercase; }
        h2 { font-size: 13px; margin: 0 0 12px; text-transform: uppercase; color: #334155; }
        .bloques { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 12px 0 16px; }
        .bloque { padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; }
        .bloque .k { font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #64748b; margin-bottom: 2px; }
        .bloque .v { font-weight: 600; }
        .liq-tabla { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .liq-tabla th { text-align: left; font-size: 10.5px; letter-spacing: .06em; text-transform: uppercase; color: #fff; background: #334155; padding: 7px 10px; }
        .liq-tabla td { padding: 6px 10px; border: 1px solid #e2e8f0; }
        .liq-tabla .fuerte td { font-weight: 700; }
        .liq-tabla .destacado td { background: #f1f5f9; }
        .liq-tabla tfoot td { background: #fef3c7; font-size: 13.5px; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .liq-subtitulo { font-size: 13px; text-transform: uppercase; margin: 18px 0 8px; }
        .liq-vacio { color: #64748b; }
        .criterio { margin-top: 18px; }
        .criterio ul { margin: 6px 0 0; padding-left: 18px; }
        .criterio li { margin-bottom: 4px; }
        .final { margin-top: 12px; font-size: 14px; font-weight: 800; }
        .obs { margin-top: 14px; padding: 10px 12px; background: #fffbeb; border-left: 3px solid #d97706; white-space: pre-line; }
        .pie { margin-top: 50px; display: flex; justify-content: flex-end; }
        .firma { width: 220px; text-align: center; border-top: 1px solid #0f172a; padding-top: 6px; font-size: 11.5px; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .hoja { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .liq-tabla th, .liq-tabla .destacado td, .liq-tabla tfoot td, .obs { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('liquidaciones.show', $l) }}">← Volver</a>
    <button type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
</div>

<div class="hoja">
    <div class="cabecera">
        <div class="empresa">{{ $empresa['nombre'] }}<small>La Reserva</small></div>
        <div class="doc">
            <div class="nro">Liquidación N° {{ $l->numero() }}</div>
            {{ $l->tipoNombre() }}<br>
            Emitida el {{ $l->created_at->format('d/m/Y') }}
        </div>
    </div>

    <h1>{{ $c->nombre_completo }}</h1>
    <h2>Liquidación general e imputación de pagos – al {{ $l->fecha->format('d/m/Y') }}</h2>

    <div class="bloques">
        <div class="bloque">
            <div class="k">Cliente</div>
            <div class="v">{{ $c->nombre_completo }}</div>
            <div>Documento: {{ $c->documento }}</div>
            @if ($c->telefono)<div>Tel.: {{ $c->telefono }}</div>@endif
        </div>
        <div class="bloque">
            <div class="k">Lote</div>
            <div class="v">Lote {{ $v->lote }} · Manzana {{ $v->manzana }}</div>
            <div>Precio de venta: {{ $v->dinero($v->precio_total) }}</div>
        </div>
    </div>

    <h2>Obligación total por decaimiento de plazos</h2>
    @include('liquidaciones._tablas')

    <div class="criterio">
        <strong>CRITERIO DE CÁLCULO</strong>
        <ul>
            <li>La liquidación comprende la totalidad de las cuotas{{ $rangoCuotas }}, consideradas decaídas, por un capital nominal de {{ $l->dinero($l->capital_total) }}.</li>
            @if ((float) $l->pagos_total > 0)
                <li>Los pagos registrados, por un total equivalente a {{ $l->dinero($l->pagos_total) }}, se deducen del capital nominal para determinar un capital pendiente de {{ $l->dinero($l->capital_pendiente) }}.</li>
            @endif
            <li>Sobre dicho capital pendiente se calcula el interés moratorio del {{ Liquidacion::tasaTexto($l->tasa_moratorio) }}% anual por el período comprendido entre el {{ $l->fecha_desde->format('d/m/Y') }} y el {{ $l->fecha->format('d/m/Y') }}. El interés punitorio se calcula al {{ Liquidacion::tasaTexto($l->tasa_punitorio) }}% del moratorio.</li>
        </ul>
    </div>

    <div class="final">SALDO TOTAL PENDIENTE AL {{ $l->fecha->format('d/m/Y') }}: {{ $l->dinero($l->saldo_total) }}</div>

    @if ($l->observaciones)
        <div class="obs"><strong>Observaciones</strong><br>{{ $l->observaciones }}</div>
    @endif

    <div class="pie">
        <div class="firma">{{ $l->user?->name ?? $empresa['nombre'] }}<br>{{ $empresa['nombre'] }}</div>
    </div>
</div>
</body>
</html>
