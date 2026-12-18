@php
    use App\Support\Moneda;
    $empresa = config('empresa');
    $sit = ['al_dia' => 'Al día', 'atrasada' => 'Con atraso', 'finalizada' => 'Cancelada', 'anulada' => 'Anulada'];
    $hayAtraso = $vencidas->isNotEmpty();
    $periodo = $desde || $hasta
        ? 'Pagos '.($desde ? 'desde el '.\Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') : '').($desde && $hasta ? ' ' : '').($hasta ? 'hasta el '.\Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') : '')
        : null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Estado de cuenta · {{ $cliente->apellido }}, {{ $cliente->nombre }} · {{ $empresa['nombre'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.extracto-estilos')
</head>
<body>
<div class="toolbar">
    <a href="{{ route('reportes.cliente', $cliente) }}">← Volver</a>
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
            <div class="t">Estado de cuenta del cliente</div>
            <div class="n">Doc. {{ $cliente->documento }}</div>
            <div class="d">Emitido el {{ now()->format('d/m/Y') }}</div>
            <div style="margin-top:4px"><span class="pill {{ $hayAtraso ? 'atrasada' : 'al_dia' }}">{{ $hayAtraso ? 'Con atraso' : 'Al día' }}</span></div>
        </div>
    </header>
    <div class="rule"></div>

    <section class="cols">
        <div class="box">
            <h3>Cliente</h3>
            <dl class="kv">
                <dt>Nombre</dt><dd>{{ $cliente->nombre_completo }}</dd>
                <dt>Documento</dt><dd>{{ $cliente->documento }}</dd>
                <dt>Teléfono</dt><dd>{{ $cliente->telefono ?: '—' }}</dd>
                <dt>Dirección</dt><dd>{{ $cliente->direccion ?: '—' }}</dd>
            </dl>
        </div>
        <div class="box">
            <h3>Cartera</h3>
            <dl class="kv">
                <dt>Lotes</dt><dd>{{ $ventas->count() }}</dd>
                <dt>Cuotas pagadas</dt><dd>{{ $ventas->sum('pagadas') }} de {{ $ventas->sum(fn ($v) => $v->cuotas->count()) }}</dd>
                <dt>Cuotas vencidas</dt><dd>{{ $vencidas->count() }}</dd>
                <dt>Pagos registrados</dt><dd>{{ $pagos->count() }}{{ $periodo ? ' (período)' : '' }}</dd>
            </dl>
        </div>
    </section>

    @foreach ($resumen as $r)
        <section class="summary">
            <div>
                <div class="k">Total comprado</div>
                <div class="v">{{ Moneda::format($r->comprado, $r->moneda) }}</div>
                <div class="s">{{ Moneda::LISTA[$r->moneda]['nombre'] ?? $r->moneda }}</div>
            </div>
            <div class="ok">
                <div class="k">Total cobrado</div>
                <div class="v">{{ Moneda::format($r->cobrado, $r->moneda) }}</div>
                <div class="s">Entregas + cuotas</div>
            </div>
            <div>
                <div class="k">Saldo pendiente</div>
                <div class="v">{{ Moneda::format($r->saldo, $r->moneda) }}</div>
                <div class="s">Cuotas por cobrar</div>
            </div>
            <div @class(['bad' => $r->vencido > 0])>
                <div class="k">Monto vencido</div>
                <div class="v">{{ Moneda::format($r->vencido, $r->moneda) }}</div>
                <div class="s">@if ($r->mora > 0)+ mora {{ Moneda::format($r->mora, $r->moneda) }}@else{{ $r->vencido > 0 ? 'Requiere regularización' : 'Sin atrasos' }}@endif</div>
            </div>
        </section>
    @endforeach

    <h2>Ventas del cliente</h2>
    @if ($ventas->isEmpty())
        <div class="empty">El cliente no tiene ventas registradas.</div>
    @else
        <table>
            <thead>
            <tr><th>Inmueble</th><th>Fecha</th><th>Plan</th><th class="r">Total</th><th class="r">Cobrado</th><th class="r">Saldo</th><th class="r">Vencido</th><th>Estado</th></tr>
            </thead>
            <tbody>
            @foreach ($ventas as $v)
                <tr>
                    <td>Lote {{ $v->lote }} · Mz {{ $v->manzana }}@if ($v->superficie)<div class="muted">{{ rtrim(rtrim(number_format($v->superficie, 2, ',', '.'), '0'), ',') }} m²</div>@endif</td>
                    <td>{{ $v->fecha_venta->format('d/m/Y') }}</td>
                    <td>{{ $v->cantidad_cuotas }} × {{ $v->dinero($v->monto_cuota, false) }}<div class="muted">{{ $v->pagadas }}/{{ $v->cuotas->count() }} pagadas</div></td>
                    <td class="r">{{ $v->dinero((float) $v->entrega_inicial + $v->totalEnCuotas()) }}</td>
                    <td class="r">{{ $v->dinero($v->cobrado) }}</td>
                    <td class="r">{{ $v->dinero($v->saldo) }}</td>
                    <td class="r">{{ $v->monto_vencido > 0 ? $v->dinero($v->monto_vencido) : '—' }}</td>
                    <td><span class="st {{ ['al_dia' => 'pendiente', 'atrasada' => 'vencida', 'finalizada' => 'pagada', 'anulada' => 'pendiente'][$v->situacion()] }}">{{ $sit[$v->situacion()] }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($vencidas->isNotEmpty())
        <h2>Cuotas vencidas <small>al {{ today()->format('d/m/Y') }}</small></h2>
        <table>
            <thead><tr><th>Inmueble</th><th class="c">Cuota</th><th>Vencimiento</th><th class="c">Días de atraso</th><th class="r">Cuota</th><th class="r">Pagado</th><th class="r">Saldo</th><th class="r">Mora</th></tr></thead>
            <tbody>
            @foreach ($vencidas as $c)
                <tr class="vencida">
                    <td>Lote {{ $c->venta->lote }} · Mz {{ $c->venta->manzana }}</td>
                    <td class="c">{{ $c->numero }}/{{ $c->venta->cantidad_cuotas }}</td>
                    <td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td>
                    <td class="c">{{ (int) $c->fecha_vencimiento->diffInDays(today()) }}</td>
                    <td class="r">{{ $c->venta->dinero($c->monto) }}</td>
                    <td class="r">{{ (float) $c->monto_pagado > 0 ? $c->venta->dinero($c->monto_pagado) : '—' }}</td>
                    <td class="r">{{ $c->venta->dinero($c->saldo()) }}</td>
                    <td class="r">{{ $c->mora > 0 ? $c->venta->dinero($c->mora) : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr>
                <td colspan="6">Total vencido</td>
                <td class="r">
                    @foreach ($vencidas->groupBy(fn ($c) => $c->venta->moneda) as $mon => $cs)
                        <div>{{ Moneda::format($cs->sum(fn ($c) => $c->saldo()), $mon) }}</div>
                    @endforeach
                </td>
                <td class="r">
                    @foreach ($vencidas->groupBy(fn ($c) => $c->venta->moneda) as $mon => $cs)
                        <div>{{ $cs->sum('mora') > 0 ? Moneda::format($cs->sum('mora'), $mon) : '—' }}</div>
                    @endforeach
                </td>
            </tr>
            </tfoot>
        </table>
    @endif

    <h2>Detalle de pagos recibidos @if ($periodo)<small>{{ $periodo }}</small>@endif</h2>
    @if ($pagos->isEmpty())
        <div class="empty">No se registraron pagos de cuotas{{ $periodo ? ' en el período' : '' }}.</div>
    @else
        <table>
            <thead><tr><th>Recibo</th><th>Fecha</th><th>Inmueble</th><th>Cuotas</th><th>Medio</th><th>Comprobante</th><th class="r">Importe</th></tr></thead>
            <tbody>
            @foreach ($pagos as $p)
                <tr>
                    <td>{{ $p->numeroRecibo() }}</td>
                    <td>{{ $p->fecha->format('d/m/Y') }}</td>
                    <td>Lote {{ $p->venta->lote }} · Mz {{ $p->venta->manzana }}</td>
                    <td>{{ $p->detalleCuotas() }}@if ((float) $p->mora > 0)<div class="muted">Incluye mora {{ $p->venta->dinero($p->mora) }}</div>@endif @if ($p->observacion)<div class="muted">{{ $p->observacion }}</div>@endif</td>
                    <td>{{ $p->medioNombre() }}{{ $p->banco ? ' · '.$p->banco : '' }}</td>
                    <td>{{ $p->comprobante ?: '—' }}</td>
                    <td class="r">{{ $p->venta->dinero($p->total()) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr>
                <td colspan="6">Total pagado</td>
                <td class="r">
                    @foreach ($pagos->groupBy(fn ($p) => $p->venta->moneda) as $mon => $ps)
                        <div>{{ Moneda::format($ps->sum(fn ($p) => $p->total()), $mon) }}</div>
                    @endforeach
                </td>
            </tr>
            </tfoot>
        </table>
    @endif
</div>
</body>
</html>
