@extends('layouts.panel')

@section('title', 'Nuevo pago')

@section('breadcrumb')
    <a href="{{ route('pagos.index') }}">Pagos</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">Nuevo pago</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Nuevo pago</h1>
            <p>Elige la venta a la que corresponde el pago. Primero aparecen las que tienen cuotas vencidas.</p>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por cliente, documento, lote o manzana..." autofocus>
            </div>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '')
                <a href="{{ route('pagos.nuevo') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($ventas->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="map" /></span>
                @if ($search !== '')
                    <h3>Sin resultados</h3>
                    <p>No hay ventas con saldo pendiente que coincidan con "{{ $search }}".</p>
                @else
                    <h3>No hay cuotas por cobrar</h3>
                    <p>Todas las ventas están pagadas o aún no se registraron ventas.</p>
                    <a href="{{ route('ventas.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nueva venta</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Cliente</th><th>Lote</th><th class="hide-sm">Próx. vencimiento</th><th class="num">Saldo pendiente</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($ventas as $v)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <div class="avatar sky">{{ mb_strtoupper(mb_substr($v->cliente->nombre, 0, 1).mb_substr($v->cliente->apellido, 0, 1)) }}</div>
                                    <div>
                                        <div class="title">{{ $v->cliente->apellido }}, {{ $v->cliente->nombre }}</div>
                                        <div class="sub">Doc. {{ $v->cliente->documento }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="white-space:nowrap"><strong>Lote {{ $v->lote }} · Mz {{ $v->manzana }}</strong></td>
                            <td class="hide-sm">
                                {{ $v->proximo_vencimiento ? \Illuminate\Support\Carbon::parse($v->proximo_vencimiento)->format('d/m/Y') : '—' }}
                                @if ($v->cuotas_vencidas_count)
                                    <div><span class="badge badge-red">{{ $v->cuotas_vencidas_count }} {{ $v->cuotas_vencidas_count == 1 ? 'vencida' : 'vencidas' }}</span></div>
                                @endif
                            </td>
                            <td class="num"><strong>{{ $v->dinero($v->saldo_pendiente) }}</strong></td>
                            <td class="actions"><a href="{{ route('pagos.create', $v) }}" class="btn btn-sm btn-primary"><x-icon name="dollar" :size="14" /> Cobrar</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$ventas" />
        @endif
    </div>
@endsection
