@extends('layouts.panel')

@section('title', 'Liquidación')

@section('content')
    <div class="page-header">
        <div>
            <h1>Liquidación <x-empresa-badge slug="la-reserva" class="lg" /></h1>
            <p>Baja de ventas por falta de pago (decaimiento de plazos) y refinanciación · {{ $total }} {{ $total === 1 ? 'liquidación' : 'liquidaciones' }}</p>
        </div>
        <div class="actions">
            <a href="{{ route('liquidaciones.create') }}" class="btn btn-primary" data-cargando><x-icon name="plus" :size="16" /> Nueva liquidación</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar" data-cargando="Buscando…">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por N°, cliente, lote o manzana...">
            </div>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '')
                <a href="{{ route('liquidaciones.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($liquidaciones->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="scale" /></span>
                @if ($search !== '')
                    <h3>Sin resultados</h3>
                    <p>No hay liquidaciones que coincidan con la búsqueda.</p>
                @else
                    <h3>Aún no hay liquidaciones</h3>
                    <p>Elegí una venta con cuotas impagas para calcular su liquidación.</p>
                @endif
                <a href="{{ route('liquidaciones.create') }}" class="btn btn-primary" data-cargando><x-icon name="plus" :size="16" /> Nueva liquidación</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>N°</th><th>Cliente</th><th class="hide-sm">Lote</th><th class="hide-sm">Fecha</th><th class="hide-sm">Tipo</th><th class="num hide-sm">Capital</th><th class="num">Saldo total</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($liquidaciones as $l)
                        <tr>
                            <td><a href="{{ route('liquidaciones.show', $l) }}" class="title" style="color:inherit">{{ $l->numero() }}</a></td>
                            <td>{{ $l->venta->cliente->apellido }}, {{ $l->venta->cliente->nombre }}</td>
                            <td class="hide-sm">Lote {{ $l->venta->lote }} · Mz {{ $l->venta->manzana }}</td>
                            <td class="hide-sm">{{ $l->fecha->format('d/m/Y') }}</td>
                            <td class="hide-sm text-2">{{ $l->tipoNombre() }}</td>
                            <td class="num hide-sm">{{ $l->dinero($l->capital_pendiente) }}</td>
                            <td class="num"><strong>{{ $l->dinero($l->saldo_total) }}</strong></td>
                            <td class="actions">
                                <a href="{{ route('liquidaciones.show', $l) }}" class="btn-icon" title="Ver" aria-label="Ver"><x-icon name="eye" :size="16" /></a>
                                <a href="{{ route('liquidaciones.imprimir', $l) }}" class="btn-icon" title="Imprimir / PDF" aria-label="Imprimir / PDF" target="_blank"><x-icon name="printer" :size="16" /></a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$liquidaciones" />
        @endif
    </div>
@endsection
