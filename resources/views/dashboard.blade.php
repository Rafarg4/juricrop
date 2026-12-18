@extends('layouts.panel')

@section('title', 'Inicio')

@php
    use App\Support\Moneda;
    $me = auth()->user();
    $nombreMes = ucfirst($mes->locale('es')->translatedFormat('F Y'));
    // Un total por moneda, cada uno en su línea (no se suman dólares con guaraníes).
    $porMoneda = function ($totales) {
        $partes = collect(Moneda::codigos())
            ->map(fn ($c) => [$c, (float) (is_object($totales[$c] ?? null) ? $totales[$c]->total : ($totales[$c] ?? 0))])
            ->filter(fn ($par) => $par[1] > 0)
            ->map(fn ($par) => '<span class="money-line">'.e(Moneda::format($par[1], $par[0])).'</span>');

        return $partes->isEmpty() ? '—' : $partes->implode('');
    };
@endphp

@section('content')
    <div class="hero-card">
        <div>
            <h1>Hola, {{ \Illuminate\Support\Str::of($me->name)->explode(' ')->first() }} 👋</h1>
            <p>Resumen de cobranzas de {{ $nombreMes }}.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1">
            <a href="{{ route('ventas.create') }}" class="btn"><x-icon name="plus" :size="16" /> Nueva venta</a>
            <a href="{{ route('pagos.index') }}" class="btn"><x-icon name="dollar" :size="16" /> Ver pagos</a>
        </div>
    </div>

    <div class="grid grid-stats stats-money">
        <div class="card stat-card">
            <span class="icon-chip green"><x-icon name="check-circle" /></span>
            <div>
                <div class="stat-value">{!! $porMoneda($cobradoMes) !!}</div>
                <div class="stat-label">Cobrado en {{ mb_strtolower($nombreMes) }} · {{ $cobradoMes->sum('cantidad') }} {{ $cobradoMes->sum('cantidad') == 1 ? 'pago' : 'pagos' }}</div>
            </div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip rose"><x-icon name="alert-circle" /></span>
            <div>
                <div class="stat-value" @if ($cuotasVencidas) style="color:var(--danger)" @endif>{!! $porMoneda($montoVencido) !!}</div>
                <div class="stat-label">Vencido sin cobrar · {{ $cuotasVencidas }} {{ $cuotasVencidas === 1 ? 'cuota' : 'cuotas' }}</div>
                @if ($moraPorMoneda->isNotEmpty())
                    <div class="mora-note" style="margin-top:2px">+ mora {{ $moraPorMoneda->map(fn ($v, $mon) => \App\Support\Moneda::format($v, $mon))->implode(' · ') }}</div>
                @endif
            </div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip amber"><x-icon name="calendar" /></span>
            <div>
                <div class="stat-value">{!! $porMoneda($porVencerMes) !!}</div>
                <div class="stat-label">Por vencer este mes · {{ $porVencerMes->sum('cantidad') }} {{ $porVencerMes->sum('cantidad') == 1 ? 'cuota' : 'cuotas' }}</div>
            </div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip"><x-icon name="map" /></span>
            <div>
                <div class="stat-value">{{ $ventasActivas }}</div>
                <div class="stat-label">Ventas en curso · {{ $vencidasPorVenta->count() }} con atraso</div>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm rose"><x-icon name="alert-circle" :size="16" /></span>
                <div>
                    <h2>Cuotas vencidas</h2>
                    <p>Clientes con cuotas atrasadas, de la deuda más antigua a la más reciente.</p>
                </div>
            </div>
            @if ($vencidasPorVenta->isEmpty())
                <div class="empty" style="padding:40px 24px">
                    <span class="icon-chip green"><x-icon name="check-circle" /></span>
                    <h3>Todo al día</h3>
                    <p>No hay cuotas vencidas sin cobrar.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table-sm" data-paginar="10">
                        <thead><tr><th>Cliente</th><th>Cuotas</th><th>Atraso</th><th class="num">Monto vencido</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($vencidasPorVenta->take(10) as $fila)
                            @php
                                $v = $fila->venta;
                                $desde = \Illuminate\Support\Carbon::parse($fila->desde);
                                $dias = (int) $desde->diffInDays(today());
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('ventas.show', $v) }}" class="row-link">
                                        <div class="title" style="font-weight:600">{{ $v->cliente->apellido }}, {{ $v->cliente->nombre }}</div>
                                        <div class="muted" style="font-size:12px">Lote {{ $v->lote }} · Mz {{ $v->manzana }}</div>
                                    </a>
                                </td>
                                <td><span class="badge badge-red">{{ $fila->cantidad }} {{ $fila->cantidad == 1 ? 'cuota' : 'cuotas' }}</span></td>
                                <td class="text-2" style="white-space:nowrap">
                                    {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}
                                    <div class="muted" style="font-size:12px">desde {{ $desde->format('d/m/Y') }}</div>
                                </td>
                                <td class="num"><strong style="color:var(--danger)">{{ $v->dinero($fila->monto) }}</strong>@if ($fila->mora > 0)<div class="mora-note">+ mora {{ $v->dinero($fila->mora) }}</div>@endif</td>
                                <td class="actions"><a href="{{ route('pagos.create', $v) }}" class="btn btn-sm">Cobrar</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($vencidasPorVenta->count() > 10)
                    <div class="pagination-wrap"><span class="muted" style="font-size:13px">Y {{ $vencidasPorVenta->count() - 10 }} ventas más con atraso.</span></div>
                @endif
            @endif
        </div>

        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm green"><x-icon name="dollar" :size="16" /></span>
                <div>
                    <h2>Cobros del mes</h2>
                    <p>Últimos pagos de {{ mb_strtolower($nombreMes) }}.</p>
                </div>
                <div class="right"><a href="{{ route('pagos.index') }}" class="btn btn-sm">Ver todos</a></div>
            </div>
            @if ($cobrosMes->isEmpty())
                <div class="empty" style="padding:40px 24px">
                    <span class="icon-chip"><x-icon name="dollar" /></span>
                    <h3>Sin cobros todavía</h3>
                    <p>Aún no se registraron pagos este mes.</p>
                </div>
            @else
                <ul class="activity">
                    @foreach ($cobrosMes as $p)
                        <li>
                            <span class="icon-chip sm green"><x-icon name="check" :size="15" /></span>
                            <div class="what">
                                <div class="title">{{ $p->venta->cliente->apellido }}, {{ $p->venta->cliente->nombre }}</div>
                                <div class="sub">{{ $p->fecha->format('d/m') }} · Cuota {{ $p->detalleCuotas() }}</div>
                            </div>
                            <a href="{{ route('pagos.recibo', $p) }}" style="text-align:right;color:inherit">
                                <strong style="white-space:nowrap">{{ $p->venta->dinero($p->total()) }}</strong>
                                <div class="muted" style="font-size:12px">Rec. {{ $p->numeroRecibo() }}</div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
