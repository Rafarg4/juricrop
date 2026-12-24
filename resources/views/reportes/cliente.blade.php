@extends('layouts.panel')

@section('title', 'Estado de cuenta')

@php
    use App\Support\Moneda;
    $sit = ['al_dia' => ['Al día', ''], 'atrasada' => ['Con atraso', 'badge-red'], 'finalizada' => ['Cancelada', 'badge-green'], 'anulada' => ['Anulada', 'badge-gray']];
    $filtroFechas = array_filter(['desde' => $desde, 'hasta' => $hasta]);
@endphp

@section('breadcrumb')
    <a href="{{ route('reportes.index') }}" class="hide-sm">Reportes</a>
    <x-icon name="chevron-right" :size="14" class="hide-sm" />
    <a href="{{ route('reportes.clientes') }}">Estado de cuenta</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $cliente->apellido }}, {{ $cliente->nombre }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $cliente->apellido }}, {{ $cliente->nombre }}</h1>
            <p>Doc. {{ $cliente->documento }}{{ $cliente->telefono ? ' · Tel. '.$cliente->telefono : '' }}{{ $cliente->direccion ? ' · '.$cliente->direccion : '' }}</p>
        </div>
        <div class="actions">
            <a href="{{ route('reportes.cliente', [$cliente, ...$filtroFechas, 'exportar' => 'excel']) }}" class="btn"><x-icon name="download" :size="16" /> Pagos a Excel</a>
            <a href="{{ route('reportes.cliente.extracto', [$cliente, ...$filtroFechas]) }}" target="_blank" class="btn btn-primary"><x-icon name="printer" :size="16" /> Extracto del cliente</a>
        </div>
    </div>

    @if ($ventas->isEmpty())
        <div class="card">
            <div class="empty">
                <span class="icon-chip"><x-icon name="map" /></span>
                <h3>Este cliente no tiene ventas</h3>
                <p>Cuando se le registre una venta de lote, aquí verás su estado de cuenta.</p>
                <a href="{{ route('ventas.create', ['cliente' => $cliente->id]) }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nueva venta</a>
            </div>
        </div>
    @else
        @foreach ($resumen as $r)
            <div class="grid grid-stats stats-money">
                <div class="card stat-card">
                    <span class="icon-chip"><x-icon name="map" /></span>
                    <div><div class="stat-value">{{ Moneda::format($r->comprado, $r->moneda) }}</div><div class="stat-label">Total comprado ({{ Moneda::LISTA[$r->moneda]['nombre'] ?? $r->moneda }})</div></div>
                </div>
                <div class="card stat-card">
                    <span class="icon-chip green"><x-icon name="check-circle" /></span>
                    <div><div class="stat-value">{{ Moneda::format($r->cobrado, $r->moneda) }}</div><div class="stat-label">Cobrado (entregas + cuotas)</div></div>
                </div>
                <div class="card stat-card">
                    <span class="icon-chip amber"><x-icon name="clock" /></span>
                    <div><div class="stat-value">{{ Moneda::format($r->saldo, $r->moneda) }}</div><div class="stat-label">Saldo pendiente</div></div>
                </div>
                <div class="card stat-card">
                    <span @class(['icon-chip', 'rose' => $r->vencido > 0, 'green' => $r->vencido <= 0])><x-icon name="alert-circle" /></span>
                    <div><div class="stat-value" @if ($r->vencido > 0) style="color:var(--danger)" @endif>{{ Moneda::format($r->vencido, $r->moneda) }}</div><div class="stat-label">Vencido sin pagar</div>@if ($r->mora > 0)<div class="mora-note">+ mora {{ Moneda::format($r->mora, $r->moneda) }}</div>@endif</div>
                </div>
            </div>
        @endforeach

        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm"><x-icon name="map" :size="16" /></span>
                <div><h2>Ventas</h2><p>{{ $ventas->count() }} {{ $ventas->count() === 1 ? 'lote' : 'lotes' }} a nombre del cliente.</p></div>
            </div>
            <div class="table-wrap">
                <table class="table-sm" data-paginar="10">
                    <thead><tr><th>Lote</th><th>Fecha</th><th class="num">Total</th><th class="num">Cobrado</th><th class="num">Saldo</th><th>Cuotas</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($ventas as $v)
                        @php [$txt, $cls] = $sit[$v->situacion()]; @endphp
                        <tr>
                            <td style="white-space:nowrap"><strong>Lote {{ $v->lote }} · Mz {{ $v->manzana }}</strong></td>
                            <td>{{ $v->fecha_venta->format('d/m/Y') }}</td>
                            <td class="num">{{ $v->dinero((float) $v->entrega_inicial + $v->totalEnCuotas()) }}</td>
                            <td class="num">{{ $v->dinero($v->cobrado) }}</td>
                            <td class="num"><strong>{{ $v->dinero($v->saldo) }}</strong></td>
                            <td style="white-space:nowrap">
                                {{ $v->pagadas }}/{{ $v->cuotas->count() }}
                                @if ($v->vencidas->isNotEmpty())<span class="badge badge-red">{{ $v->vencidas->count() }} venc.</span>@endif
                            </td>
                            <td><span class="badge {{ $cls }}">{{ $txt }}</span></td>
                            <td class="actions">
                                <a href="{{ route('ventas.show', $v) }}" class="btn-icon" title="Ver venta" aria-label="Ver venta"><x-icon name="eye" :size="16" /></a>
                                <a href="{{ route('ventas.extracto', $v) }}" target="_blank" class="btn-icon" title="Extracto de la venta" aria-label="Extracto de la venta"><x-icon name="printer" :size="16" /></a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($vencidas->isNotEmpty())
            <div class="card">
                <div class="card-head">
                    <span class="icon-chip sm rose"><x-icon name="alert-circle" :size="16" /></span>
                    <div><h2>Cuotas vencidas</h2><p>{{ $vencidas->count() }} {{ $vencidas->count() === 1 ? 'cuota' : 'cuotas' }} sin pagar.</p></div>
                </div>
                <div class="table-wrap">
                    <table class="table-sm" data-paginar="10">
                        <thead><tr><th>Lote</th><th>Cuota</th><th>Vencimiento</th><th>Atraso</th><th class="num">Saldo</th><th class="num">Mora</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($vencidas as $c)
                            <tr class="row-vencida">
                                <td>Lote {{ $c->venta->lote }} · Mz {{ $c->venta->manzana }}</td>
                                <td>{{ $c->esRefuerzo() ? $c->etiqueta() : 'N° '.$c->etiquetaDe($c->venta->cantidad_cuotas) }}{{ (float) $c->monto_pagado > 0 ? ' (parcial)' : '' }}</td>
                                <td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td>
                                <td>{{ (int) $c->fecha_vencimiento->diffInDays(today()) }} días</td>
                                <td class="num"><strong>{{ $c->venta->dinero($c->saldo()) }}</strong></td>
                                <td class="num mora-col">{{ $c->mora > 0 ? $c->venta->dinero($c->mora) : '—' }}</td>
                                <td class="actions"><a href="{{ route('pagos.create', $c->venta) }}" class="btn btn-sm">Cobrar</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm green"><x-icon name="dollar" :size="16" /></span>
                <div><h2>Pagos del cliente</h2><p>{{ $pagos->count() }} {{ $pagos->count() === 1 ? 'pago' : 'pagos' }}{{ $desde || $hasta ? ' en el período elegido' : ' en total' }}.</p></div>
            </div>
            <form method="GET" class="toolbar">
                <div class="field-inline"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $desde }}"></div>
                <div class="field-inline"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $hasta }}"></div>
                <button type="submit" class="btn">Filtrar</button>
                @if ($desde || $hasta)
                    <a href="{{ route('reportes.cliente', $cliente) }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Ver todos</a>
                @endif
            </form>
            @if ($pagos->isEmpty())
                <div class="empty" style="padding:36px 24px"><p style="margin:0">No hay pagos registrados{{ $desde || $hasta ? ' en ese período' : '' }}.</p></div>
            @else
                <div class="table-wrap">
                    <table class="table-sm" data-paginar="10">
                        <thead><tr><th>Recibo</th><th>Fecha</th><th>Lote</th><th>Cuotas</th><th class="hide-sm">Medio</th><th class="hide-sm">Comprobante</th><th class="num">Monto</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($pagos->sortByDesc(fn ($p) => [$p->fecha, $p->id]) as $p)
                            <tr>
                                <td><strong>{{ $p->numeroRecibo() }}</strong></td>
                                <td>{{ $p->fecha->format('d/m/Y') }}</td>
                                <td style="white-space:nowrap">Lote {{ $p->venta->lote }} · Mz {{ $p->venta->manzana }}</td>
                                <td>{{ $p->detalleCuotas() }}@if ($p->observacion)<div class="muted" style="font-size:12px">{{ $p->observacion }}</div>@endif</td>
                                <td class="hide-sm">{{ $p->medioNombre() }}{{ $p->banco ? ' · '.$p->banco : '' }}</td>
                                <td class="hide-sm">{{ $p->comprobante ?: '—' }}</td>
                                <td class="num"><strong>{{ $p->venta->dinero($p->total()) }}</strong>@if ((float) $p->mora > 0)<div class="mora-note">incl. mora {{ $p->venta->dinero($p->mora) }}</div>@endif</td>
                                <td class="actions"><a href="{{ route('pagos.recibo', $p) }}" class="btn-icon" title="Ticket" aria-label="Ticket"><x-icon name="printer" :size="16" /></a></td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="6"><strong>Total pagado</strong></td>
                            <td class="num">
                                @foreach ($pagos->groupBy(fn ($p) => $p->venta->moneda) as $mon => $ps)
                                    <strong class="money-line">{{ Moneda::format($ps->sum(fn ($p) => $p->total()), $mon) }}</strong>
                                @endforeach
                            </td>
                            <td></td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
