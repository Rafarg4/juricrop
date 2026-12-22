@extends('layouts.panel')

@section('title', 'Pagos de clientes')

@php use App\Support\Moneda; @endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>Pagos de clientes <x-empresa-badge slug="juridico" class="lg" /></h1>
            <p>
                Del {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') }} al {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') }}
                @forelse ($totales as $t)
                    · {{ Moneda::format($t->total, $t->moneda) }} en {{ $t->cantidad }} {{ $t->cantidad == 1 ? 'pago' : 'pagos' }}
                @empty
                    · sin pagos
                @endforelse
            </p>
        </div>
        <div class="actions">
            <a href="{{ route('cobros.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Registrar pago</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por cliente, concepto o comprobante...">
            </div>
            <input type="date" name="desde" value="{{ $desde }}" aria-label="Desde" style="max-width:160px">
            <input type="date" name="hasta" value="{{ $hasta }}" aria-label="Hasta" style="max-width:160px">
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '' || request()->has('desde'))
                <a href="{{ route('cobros.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($cobros->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="dollar" /></span>
                <h3>Sin pagos</h3>
                <p>No hay pagos de clientes en este período.</p>
                <a href="{{ route('cobros.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Registrar pago</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>Fecha</th><th>Cliente</th><th>Concepto</th><th class="hide-sm">Medio</th><th class="hide-sm">Comprobante</th><th class="num">Monto</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($cobros as $c)
                        <tr>
                            <td>{{ $c->fecha->format('d/m/Y') }}</td>
                            <td>{{ $c->cliente->apellido }}, {{ $c->cliente->nombre }}</td>
                            <td>
                                {{ $c->concepto }}
                                @if ($c->presupuesto)
                                    <div class="sub"><a href="{{ route('presupuestos.show', $c->presupuesto) }}">Presupuesto N° {{ $c->presupuesto->numero() }}</a></div>
                                @endif
                                @if ($c->observacion)<div class="muted" style="font-size:12px">{{ $c->observacion }}</div>@endif
                            </td>
                            <td class="hide-sm">{{ $c->medioNombre() }}</td>
                            <td class="hide-sm">{{ $c->comprobante ?: '—' }}</td>
                            <td class="num"><strong>{{ $c->dinero() }}</strong></td>
                            <td class="actions">
                                @if (auth()->user()->puedeEditar())
                                    <a href="{{ route('cobros.edit', $c) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                                    <form method="POST" action="{{ route('cobros.destroy', $c) }}" data-confirm="¿Eliminar el pago de {{ $c->cliente->nombre_completo }} por {{ $c->dinero() }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon danger" title="Eliminar" aria-label="Eliminar"><x-icon name="trash" :size="16" /></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$cobros" />
        @endif
    </div>
@endsection
