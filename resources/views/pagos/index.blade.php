@extends('layouts.panel')

@section('title', 'Pagos')

@php
    use App\Support\Moneda;
    $hoy = today();
    $rangos = [
        'Este mes' => [$hoy->copy()->startOfMonth(), $hoy],
        'Mes anterior' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
        'Últimos 30 días' => [$hoy->copy()->subDays(29), $hoy],
        'Este año' => [$hoy->copy()->startOfYear(), $hoy],
    ];
    $base = collect($filtros)->except(['desde', 'hasta'])->filter(fn ($v) => $v !== '' && $v !== 'activos')->all();
@endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>Pagos</h1>
            <p>Cobros registrados del {{ \Illuminate\Support\Carbon::parse($filtros['desde'])->format('d/m/Y') }} al {{ \Illuminate\Support\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}.</p>
        </div>
        <div class="actions">
            <a href="{{ request()->fullUrlWithQuery(['exportar' => 'excel', 'page' => null]) }}" class="btn"><x-icon name="download" :size="16" /> Exportar a Excel</a>
            <a href="{{ route('pagos.nuevo') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo pago</a>
        </div>
    </div>

    @if ($totales->isNotEmpty())
    <div class="grid grid-stats stats-money">
        @foreach ($totales as $t)
            <div class="card stat-card">
                <span class="icon-chip green"><x-icon name="dollar" /></span>
                <div>
                    <div class="stat-value">{{ Moneda::format($t->total, $t->moneda) }}</div>
                    <div class="stat-label">Cobrado en {{ mb_strtolower(Moneda::LISTA[$t->moneda]['nombre'] ?? $t->moneda) }} · {{ $t->cantidad }} {{ $t->cantidad == 1 ? 'pago' : 'pagos' }}@if ((float) $t->mora > 0) · incl. mora {{ Moneda::format($t->mora, $t->moneda) }}@endif</div>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    <div class="card">
        <form method="GET" class="filtros">
            <div class="filtros-row">
                <div class="input-icon" style="flex:1;min-width:240px">
                    <x-icon name="search" :size="16" />
                    <input type="text" name="q" value="{{ $filtros['q'] }}" placeholder="Cliente, documento, lote, N° de recibo o comprobante...">
                </div>
                <div class="field-inline"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $filtros['desde'] }}"></div>
                <div class="field-inline"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $filtros['hasta'] }}"></div>
            </div>
            <div class="filtros-row">
                <select name="medio" aria-label="Medio de pago">
                    <option value="">Todos los medios</option>
                    @foreach (\App\Models\Pago::MEDIOS as $k => $label)
                        <option value="{{ $k }}" @selected($filtros['medio'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="moneda" aria-label="Moneda">
                    <option value="">Todas las monedas</option>
                    @foreach (Moneda::LISTA as $k => $m)
                        <option value="{{ $k }}" @selected($filtros['moneda'] === $k)>{{ $m['nombre'] }}</option>
                    @endforeach
                </select>
                <select name="estado" aria-label="Estado">
                    <option value="activos" @selected($filtros['estado'] === 'activos')>Pagos vigentes</option>
                    <option value="anulados" @selected($filtros['estado'] === 'anulados')>Solo anulados</option>
                    <option value="todos" @selected($filtros['estado'] === 'todos')>Todos</option>
                </select>
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('pagos.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            </div>
            <div class="quick-fill" style="margin:0">
                @foreach ($rangos as $label => [$d, $h])
                    @php $activo = $filtros['desde'] === $d->toDateString() && $filtros['hasta'] === $h->toDateString(); @endphp
                    <a href="{{ route('pagos.index', [...$base, 'desde' => $d->toDateString(), 'hasta' => $h->toDateString()]) }}" @class(['pill', 'pill-active' => $activo])>{{ $label }}</a>
                @endforeach
            </div>
        </form>

        @if ($pagos->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="dollar" /></span>
                <h3>No hay pagos</h3>
                <p>No se encontraron pagos con estos filtros.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table-sm">
                    <thead>
                    <tr><th>Recibo</th><th>Fecha</th><th>Cliente</th><th class="hide-sm">Cuotas</th><th class="hide-sm">Medio</th><th class="hide-sm">Comprobante</th><th class="num">Monto</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($pagos as $p)
                        <tr @class(['row-anulado' => $p->anulado()])>
                            <td><strong>{{ $p->numeroRecibo() }}</strong></td>
                            <td style="white-space:nowrap">{{ $p->fecha->format('d/m/Y') }}</td>
                            <td>
                                <a href="{{ route('ventas.show', $p->venta) }}" class="row-link">
                                    <div class="title" style="font-weight:600">{{ $p->venta->cliente->apellido }}, {{ $p->venta->cliente->nombre }}</div>
                                    <div class="muted" style="font-size:12px">Lote {{ $p->venta->lote }} · Mz {{ $p->venta->manzana }}</div>
                                </a>
                            </td>
                            <td class="hide-sm">
                                {{ $p->detalleCuotas() }}
                                @if ($p->anulado())
                                    <div><span class="badge badge-red" title="{{ $p->motivo_anulacion }}">Anulado</span></div>
                                @elseif ($p->observacion)
                                    <div class="muted" style="font-size:12px">{{ $p->observacion }}</div>
                                @endif
                            </td>
                            <td class="hide-sm">{{ $p->medioNombre() }}@if ($p->banco)<div class="muted" style="font-size:12px">{{ $p->banco }}</div>@endif</td>
                            <td class="hide-sm">{{ $p->comprobante ?: '—' }}</td>
                            <td class="num"><strong>{{ $p->venta->dinero($p->total()) }}</strong>@if ((float) $p->mora > 0)<div class="mora-note">incl. mora {{ $p->venta->dinero($p->mora) }}</div>@endif</td>
                            <td class="actions">
                                <a href="{{ route('pagos.recibo', $p) }}" class="btn-icon" title="Ver recibo" aria-label="Ver recibo"><x-icon name="printer" :size="16" /></a>
                                <a href="{{ route('ventas.show', $p->venta) }}" class="btn-icon" title="Ver venta" aria-label="Ver venta"><x-icon name="eye" :size="16" /></a>
                                @if (! $p->anulado() && auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('pagos.anular', $p) }}" data-anular data-recibo="{{ $p->numeroRecibo() }}" data-monto="{{ $p->venta->dinero($p->total()) }}" data-cliente="{{ $p->venta->cliente->apellido }}, {{ $p->venta->cliente->nombre }}">
                                        @csrf
                                        <input type="hidden" name="motivo">
                                        <button type="submit" class="btn-icon danger" title="Anular pago" aria-label="Anular pago"><x-icon name="x" :size="16" /></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$pagos" />
        @endif
    </div>
@endsection
