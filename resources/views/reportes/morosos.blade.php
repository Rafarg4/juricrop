@extends('layouts.panel')

@section('title', 'Clientes morosos')

@php
    use App\Support\Moneda;
    $lineas = fn ($montos) => collect($montos)->filter(fn ($v) => $v > 0)->map(fn ($v, $mon) => '<span class="money-line">'.e(Moneda::format($v, $mon)).'</span>')->implode('') ?: '—';
    $tono = fn ($dias) => match (true) { $dias > 90 => 'badge-red', $dias > 30 => 'badge-amber', default => 'badge-gray' };
@endphp

@section('breadcrumb')
    <a href="{{ route('reportes.index') }}">Reportes</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">Clientes morosos</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Clientes morosos</h1>
            <p>Situación al {{ today()->format('d/m/Y') }} · {{ $morosos->count() }} {{ $morosos->count() === 1 ? 'cliente' : 'clientes' }} con cuotas vencidas.</p>
        </div>
        <div class="actions no-print">
            <button type="button" class="btn" onclick="window.print()"><x-icon name="printer" :size="16" /> Imprimir</button>
            <a href="{{ request()->fullUrlWithQuery(['exportar' => 'excel']) }}" class="btn"><x-icon name="download" :size="16" /> Exportar a Excel</a>
        </div>
    </div>

    <div class="grid grid-stats stats-money">
        @foreach ($tramos as $nombre => $montos)
            <div class="card stat-card">
                <span @class(['icon-chip', 'sky' => $nombre === '1-30', 'amber' => in_array($nombre, ['31-60', '61-90']), 'rose' => $nombre === '+90'])><x-icon name="clock" /></span>
                <div>
                    <div class="stat-value">{!! $lineas($montos) !!}</div>
                    <div class="stat-label">{{ $nombre === '+90' ? 'Más de 90' : $nombre }} días de atraso</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" class="toolbar no-print">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $filtros['q'] }}" placeholder="Buscar por cliente, documento, lote o manzana...">
            </div>
            <select name="atraso" aria-label="Atraso mínimo">
                <option value="1" @selected($filtros['atraso'] === 1)>Cualquier atraso</option>
                <option value="30" @selected($filtros['atraso'] === 30)>Más de 30 días</option>
                <option value="60" @selected($filtros['atraso'] === 60)>Más de 60 días</option>
                <option value="90" @selected($filtros['atraso'] === 90)>Más de 90 días</option>
            </select>
            <select name="moneda" aria-label="Moneda">
                <option value="">Todas las monedas</option>
                @foreach (Moneda::LISTA as $k => $mon)
                    <option value="{{ $k }}" @selected($filtros['moneda'] === $k)>{{ $mon['nombre'] }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Filtrar</button>
            @if ($filtros['q'] !== '' || $filtros['atraso'] !== 1 || $filtros['moneda'] !== '')
                <a href="{{ route('reportes.morosos') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($morosos->isEmpty())
            <div class="empty">
                <span class="icon-chip green"><x-icon name="check-circle" /></span>
                <h3>Sin morosos</h3>
                <p>No hay clientes con cuotas vencidas para estos filtros.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table-sm" data-paginar="10">
                    <thead>
                    <tr><th>Cliente</th><th>Lotes</th><th>Cuotas</th><th>Atraso</th><th class="num">Monto vencido</th><th class="num">Mora</th><th class="hide-sm">Último pago</th><th class="no-print"></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($morosos as $m)
                        <tr>
                            <td>
                                <a href="{{ route('reportes.cliente', $m->cliente) }}" class="row-link">
                                    <div class="title" style="font-weight:600">{{ $m->cliente->apellido }}, {{ $m->cliente->nombre }}</div>
                                    <div class="muted" style="font-size:12px">Doc. {{ $m->cliente->documento }}{{ $m->cliente->telefono ? ' · '.$m->cliente->telefono : '' }}</div>
                                </a>
                            </td>
                            <td style="white-space:nowrap">
                                @foreach ($m->ventas as $v)
                                    <div>Lote {{ $v->lote }} · Mz {{ $v->manzana }}</div>
                                @endforeach
                            </td>
                            <td><span class="badge badge-red">{{ $m->cuotas }} {{ $m->cuotas === 1 ? 'vencida' : 'vencidas' }}</span></td>
                            <td style="white-space:nowrap">
                                <span class="badge {{ $tono($m->dias) }}">{{ $m->dias }} días</span>
                                <div class="muted" style="font-size:12px">desde {{ $m->desde->format('d/m/Y') }}</div>
                            </td>
                            <td class="num"><strong style="color:var(--danger)">{!! $lineas($m->montos) !!}</strong></td>
                            <td class="num mora-col">{!! $lineas($m->moras) !!}</td>
                            <td class="hide-sm text-2">{{ $m->ultimo_pago?->format('d/m/Y') ?? 'Sin pagos' }}</td>
                            <td class="actions no-print">
                                <a href="{{ route('reportes.cliente', $m->cliente) }}" class="btn-icon" title="Estado de cuenta" aria-label="Estado de cuenta"><x-icon name="file-text" :size="16" /></a>
                                @if ($m->ventas->count() === 1)
                                    <a href="{{ route('pagos.create', $m->ventas->first()) }}" class="btn btn-sm">Cobrar</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="2"><strong>Total vencido</strong></td>
                        <td><strong>{{ $morosos->sum('cuotas') }} cuotas</strong></td>
                        <td></td>
                        <td class="num"><strong>{!! $lineas($totales) !!}</strong></td>
                        <td class="num mora-col"><strong>{!! $lineas($totalesMora) !!}</strong></td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
@endsection
