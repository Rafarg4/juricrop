@php
    use App\Support\Moneda;
    $empresa = config('empresa');
    $conInteres = $venta->tieneInteres();
    $moneda = Moneda::LISTA[$venta->moneda] ?? ['nombre' => $venta->moneda, 'simbolo' => $venta->moneda];
    $m = fn ($x) => $venta->dinero($x, false);   // importe sin símbolo (tablas)
    $M = fn ($x) => $venta->dinero($x);          // importe con símbolo
    $nroVenta = 'V-'.str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);
    $porcentaje = $cuotas->count() ? round($pagadas / $cuotas->count() * 100) : 0;
    $superficie = $venta->superficie ? rtrim(rtrim(number_format($venta->superficie, 2, ',', '.'), '0'), ',').' m²' : '—';
    $situacion = $venta->situacion();
    $situacionTxt = ['al_dia' => 'Al día', 'atrasada' => 'Con atraso', 'finalizada' => 'Cancelada', 'anulada' => 'Anulada', 'liquidada' => 'Liquidada'][$situacion];
    $totalAPagar = (float) $venta->entrega_inicial + $venta->totalEnCuotas();
    $cobrado = (float) $venta->entrega_inicial + $pagado;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Extracto {{ $nroVenta }} · {{ $venta->cliente->apellido }} · {{ $empresa['nombre'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.extracto-estilos')
</head>
<body>
<div class="toolbar">
    <a href="{{ route('ventas.show', $venta) }}">← Volver a la venta</a>
    <span class="hint">Consejo: en la ventana de impresión elige "Guardar como PDF" para enviarlo por correo o WhatsApp.</span>
    <button type="button" onclick="window.print()">Imprimir / PDF</button>
</div>

<div class="sheet">
    <header class="head">
        <div class="brand">
            <div class="logo">{{ mb_strtoupper(mb_substr($empresa['nombre'], 0, 1)) }}</div>
            <div>
                <div class="name">{{ $empresa['nombre'] }}</div>
                <div class="meta">
                    @if ($empresa['ruc'])RUC {{ $empresa['ruc'] }}<br>@endif
                    @if ($empresa['direccion']){{ $empresa['direccion'] }}<br>@endif
                    {{ collect([$empresa['telefono'], $empresa['email']])->filter()->implode(' · ') }}
                </div>
            </div>
        </div>
        <div class="doc">
            <div class="t">Estado de cuenta</div>
            <div class="n">{{ $nroVenta }}</div>
            <div class="d">Emitido el {{ now()->format('d/m/Y') }}</div>
            <div style="margin-top:4px"><span class="pill {{ $situacion }}">{{ $situacionTxt }}</span></div>
        </div>
    </header>
    <div class="rule"></div>

    <section class="cols">
        <div class="box">
            <h3>Cliente</h3>
            <dl class="kv">
                <dt>Nombre</dt><dd>{{ $venta->cliente->nombre_completo }}</dd>
                <dt>Documento</dt><dd>{{ $venta->cliente->documento }}</dd>
                <dt>Teléfono</dt><dd>{{ $venta->cliente->telefono ?: '—' }}</dd>
                <dt>Dirección</dt><dd>{{ $venta->cliente->direccion ?: '—' }}</dd>
            </dl>
        </div>
        <div class="box">
            <h3>Inmueble</h3>
            <dl class="kv">
                <dt>Lote</dt><dd>{{ $venta->lote }}</dd>
                <dt>Manzana</dt><dd>{{ $venta->manzana }}</dd>
                <dt>Superficie</dt><dd>{{ $superficie }}</dd>
                <dt>Fecha de venta</dt><dd>{{ $venta->fecha_venta->format('d/m/Y') }}</dd>
            </dl>
        </div>
    </section>

    <section class="box">
        <h3>Condiciones de pago · {{ $moneda['nombre'] }}</h3>
        <div class="cond">
            <div><div class="k">Precio total</div><div class="v">{{ $M($venta->precio_total) }}</div></div>
            <div><div class="k">Entrega inicial{{ $venta->fecha_entrega ? ' ('.$venta->fecha_entrega->format('d/m/Y').')' : '' }}</div><div class="v">{{ $M($venta->entrega_inicial) }}</div></div>
            <div><div class="k">Monto financiado</div><div class="v">{{ $M($venta->monto_financiado) }}</div></div>
            <div><div class="k">Plan</div><div class="v big">{{ $venta->cantidad_cuotas }} cuotas de {{ $M($venta->monto_cuota) }}</div></div>
            <div><div class="k">Tasa de interés</div><div class="v">{{ $venta->textoInteres() }}</div></div>
            @if ($venta->tieneRefuerzos())<div><div class="k">Refuerzos</div><div class="v">{{ $venta->condicionesRefuerzos() }}</div></div>@endif
            <div><div class="k">Total intereses</div><div class="v">{{ $M($venta->total_intereses) }}</div></div>
            <div><div class="k">Vencimientos</div><div class="v">Día {{ $venta->fecha_primer_vencimiento->day }} de cada mes</div></div>
            <div><div class="k">Total a pagar</div><div class="v">{{ $M($totalAPagar) }}</div></div>
            @if ($venta->condicionesMora())
                <div><div class="k">Mora por atraso</div><div class="v">{{ $venta->condicionesMora() }}</div></div>
            @endif
        </div>
    </section>

    <section class="summary">
        <div class="ok">
            <div class="k">Total cobrado</div>
            <div class="v">{{ $M($cobrado) }}</div>
            <div class="s">Entrega + {{ $pagos->count() }} {{ $pagos->count() === 1 ? 'pago' : 'pagos' }}</div>
        </div>
        <div>
            <div class="k">Saldo pendiente</div>
            <div class="v">{{ $M($saldo) }}</div>
            <div class="s">{{ $cuotas->count() - $pagadas }} {{ $cuotas->count() - $pagadas === 1 ? 'cuota' : 'cuotas' }} por cobrar</div>
        </div>
        <div @class(['bad' => $vencidas->isNotEmpty()])>
            <div class="k">Monto vencido</div>
            <div class="v">{{ $M($montoVencido) }}</div>
            <div class="s">{{ $vencidas->count() }} {{ $vencidas->count() === 1 ? 'cuota vencida' : 'cuotas vencidas' }}@if ($moraTotal > 0) · + mora {{ $M($moraTotal) }}@endif</div>
        </div>
        <div>
            <div class="k">Próximo vencimiento</div>
            <div class="v">{{ $proxima ? $proxima->fecha_vencimiento->format('d/m/Y') : '—' }}</div>
            <div class="s">{{ $proxima ? ($proxima->esRefuerzo() ? ucfirst($proxima->etiqueta()) : 'Cuota N° '.$proxima->orden).' · '.$M($proxima->saldo()) : 'Sin cuotas futuras' }}</div>
        </div>
    </section>
    <div class="progress">
        <span>{{ $pagadas }} de {{ $cuotas->count() }} cuotas pagadas</span>
        <div class="bar"><div style="width: {{ $porcentaje }}%"></div></div>
        <strong>{{ $porcentaje }}%</strong>
    </div>

    <h2>Plan de cuotas <small>Importes en {{ $moneda['simbolo'] }}</small></h2>
    <table>
        <thead>
        <tr>
            <th class="c">N°</th><th>Vencimiento</th>
            @if ($conInteres)<th class="r">Capital</th><th class="r">Interés</th>@endif
            <th class="r">Cuota</th><th class="r">Pagado</th><th class="r">Saldo</th><th>Fecha pago</th><th>Estado</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($cuotas as $c)
            @php $estado = $c->estadoVisible(); @endphp
            <tr @class(['vencida' => $estado === 'vencida'])>
                <td class="c">{{ $c->etiquetaCorta() }}</td>
                <td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td>
                @if ($conInteres)
                    <td class="r">{{ $m($c->capital) }}</td>
                    <td class="r">{{ $m($c->interes) }}</td>
                @endif
                <td class="r">{{ $m($c->monto) }}</td>
                <td class="r">{{ (float) $c->monto_pagado > 0 ? $m($c->monto_pagado) : '—' }}</td>
                <td class="r">{{ $c->saldo() > 0 ? $m($c->saldo()) : '—' }}</td>
                <td>{{ $c->fecha_pago?->format('d/m/Y') ?? '—' }}</td>
                <td>
                    <span class="st {{ $estado }}">
                        {{ ['pagada' => 'Pagada', 'parcial' => 'Parcial', 'vencida' => 'Vencida', 'pendiente' => 'Pendiente'][$estado] }}{{ $estado === 'vencida' && (float) $c->monto_pagado > 0 ? ' (parcial)' : '' }}
                    </span>
                    @if (isset($moras[$c->id]))<div class="muted" style="color:#b91c1c">Mora {{ $M($moras[$c->id]['mora']) }}</div>@endif
                </td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
        <tr>
            <td colspan="2">Totales</td>
            @if ($conInteres)
                <td class="r">{{ $m($cuotas->sum('capital')) }}</td>
                <td class="r">{{ $m($cuotas->sum('interes')) }}</td>
            @endif
            <td class="r">{{ $m($cuotas->sum('monto')) }}</td>
            <td class="r">{{ $m($pagado) }}</td>
            <td class="r">{{ $m($saldo) }}</td>
            <td colspan="2"></td>
        </tr>
        </tfoot>
    </table>

    <h2>Detalle de pagos recibidos <small>Importes en {{ $moneda['simbolo'] }}</small></h2>
    @if ((float) $venta->entrega_inicial <= 0 && $pagos->isEmpty())
        <div class="empty">No se registraron pagos hasta la fecha de emisión.</div>
    @else
        <table>
            <thead>
            <tr><th>Recibo</th><th>Fecha</th><th>Concepto</th><th>Medio</th><th>Comprobante</th><th class="r">Importe</th></tr>
            </thead>
            <tbody>
            @if ((float) $venta->entrega_inicial > 0)
                <tr>
                    <td class="muted">—</td>
                    <td>{{ $venta->fecha_entrega?->format('d/m/Y') ?? $venta->fecha_venta->format('d/m/Y') }}</td>
                    <td>Entrega inicial</td>
                    <td class="muted">—</td><td class="muted">—</td>
                    <td class="r">{{ $m($venta->entrega_inicial) }}</td>
                </tr>
            @endif
            @foreach ($pagos as $p)
                <tr>
                    <td>{{ $p->numeroRecibo() }}</td>
                    <td>{{ $p->fecha->format('d/m/Y') }}</td>
                    <td>Cuota {{ $p->detalleCuotas() }}@if ((float) $p->mora > 0)<div class="muted">Incluye mora {{ $m($p->mora) }}</div>@endif @if ($p->observacion)<div class="muted">{{ $p->observacion }}</div>@endif</td>
                    <td>{{ $p->medioNombre() }}{{ $p->banco ? ' · '.$p->banco : '' }}</td>
                    <td>{{ $p->comprobante ?: '—' }}</td>
                    <td class="r">{{ $m($p->total()) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr><td colspan="5">Total cobrado</td><td class="r">{{ $m($cobrado) }}</td></tr>
            </tfoot>
        </table>
    @endif

    @if ($venta->observaciones)
        <div class="obs"><strong>Observaciones:</strong> {{ $venta->observaciones }}</div>
    @endif
</div>
</body>
</html>
