@extends('layouts.panel')

@section('title', 'Ventas de lotes')

@section('content')
    <div class="page-header">
        <div>
            <h1>Ventas de lotes</h1>
            <p>{{ $total }} {{ $total === 1 ? 'venta registrada' : 'ventas registradas' }}.</p>
        </div>
        <div class="actions">
            <a href="{{ route('ventas.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nueva venta</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por cliente, documento, lote o manzana...">
            </div>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '')
                <a href="{{ route('ventas.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($ventas->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="map" /></span>
                @if ($search !== '')
                    <h3>Sin resultados</h3>
                    <p>No hay ventas que coincidan con "{{ $search }}".</p>
                @else
                    <h3>Aún no hay ventas</h3>
                    <p>Registra la primera venta de un lote y genera su plan de cuotas.</p>
                @endif
                <a href="{{ route('ventas.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nueva venta</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>Cliente</th><th>Lote</th><th class="num">Total</th><th class="hide-sm">Pagado</th><th class="num">Falta pagar</th><th class="hide-sm">Próx. vencimiento</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($ventas as $v)
                        @php
                            // Mismo criterio que la ficha: cobrado = entrega + cuotas pagadas; falta = total en cuotas - pagado.
                            $pagadoCuotas = (float) $v->pagado_cuotas;
                            $cobrado = (float) $v->entrega_inicial + $pagadoCuotas;
                            $totalAPagar = (float) $v->entrega_inicial + $v->totalEnCuotas();
                            $falta = max($v->totalEnCuotas() - $pagadoCuotas, 0);
                            $porcentaje = $totalAPagar > 0 ? min(100, (int) floor($cobrado / $totalAPagar * 100)) : 0;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('ventas.show', $v) }}" class="row-link cell-main">
                                    <div class="avatar sky">{{ mb_strtoupper(mb_substr($v->cliente->nombre, 0, 1).mb_substr($v->cliente->apellido, 0, 1)) }}</div>
                                    <div>
                                        <div class="title">{{ $v->cliente->apellido }}, {{ $v->cliente->nombre }}</div>
                                        <div class="sub">Venta {{ $v->fecha_venta->format('d/m/Y') }}</div>
                                    </div>
                                </a>
                            </td>
                            <td>
                                <div style="font-weight:600;white-space:nowrap">Lote {{ $v->lote }} · Mz {{ $v->manzana }}</div>
                                @if ($v->superficie)<div class="muted" style="font-size:12.5px">{{ rtrim(rtrim(number_format($v->superficie, 2, ',', '.'), '0'), ',') }} m²</div>@endif
                            </td>
                            <td class="num">
                                <strong>{{ $v->dinero($v->precio_total) }}</strong>
                                <div class="muted" style="font-size:12.5px">{{ $v->cantidad_cuotas }} × {{ $v->dinero($v->monto_cuota, false) }}</div>
                            </td>
                            <td class="hide-sm pago-celda">
                                <div class="pago-celda-top">
                                    <span class="pago-pct">{{ $porcentaje }}%</span>
                                    <span class="text-2">{{ $v->dinero($cobrado, false) }}</span>
                                </div>
                                <div class="progress progress-lg"><div style="width: {{ $porcentaje }}%"></div></div>
                                <div class="muted" style="font-size:12px;margin-top:4px">{{ $v->cuotas_pagadas_count }} de {{ $v->cuotas_count }} cuotas</div>
                            </td>
                            <td class="num">
                                @if ($falta > 0)
                                    <span class="falta-monto">{{ $v->dinero($falta) }}</span>
                                    <div class="muted" style="font-size:12.5px">{{ 100 - $porcentaje }}% restante</div>
                                @else
                                    <span class="falta-monto pagado">Pagado</span>
                                @endif
                            </td>
                            <td class="hide-sm text-2">{{ $v->proximo_vencimiento ? \Illuminate\Support\Carbon::parse($v->proximo_vencimiento)->format('d/m/Y') : '—' }}</td>
                            <td>@include('ventas._situacion', ['situacion' => $v->situacion()])</td>
                            <td class="actions">
                                <a href="{{ route('ventas.show', $v) }}" class="btn-icon" title="Ver ficha" aria-label="Ver ficha"><x-icon name="eye" :size="16" /></a>
                                <a href="{{ route('ventas.extracto', $v) }}" target="_blank" class="btn-icon" title="Imprimir extracto" aria-label="Imprimir extracto"><x-icon name="printer" :size="16" /></a>
                                @if (auth()->user()->puedeEditar())
                                    <a href="{{ route('ventas.edit', $v) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$ventas" />
        @endif
    </div>
@endsection
