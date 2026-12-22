@extends('layouts.panel')

@php
    use App\Models\Presupuesto;
    $p = $presupuesto;
    $saldo = max((float) $p->total - $cobrado, 0);
    $puedeEditar = auth()->user()->puedeEditar();
@endphp

@section('title', 'Presupuesto N° '.$p->numero())

@section('breadcrumb')
    <a href="{{ route('presupuestos.index') }}">Presupuestos</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">N° {{ $p->numero() }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Presupuesto N° {{ $p->numero() }} <span class="badge {{ $p->estadoBadge() }}">{{ $p->estadoNombre() }}</span></h1>
            <p>{{ $p->cliente->apellido }}, {{ $p->cliente->nombre }} · {{ $p->asunto }}</p>
        </div>
        <div class="actions">
            <a href="{{ route('presupuestos.index') }}" class="btn"><x-icon name="arrow-left" :size="16" /> Volver</a>
            <a href="{{ route('presupuestos.imprimir', $p) }}" class="btn btn-primary" target="_blank"><x-icon name="printer" :size="16" /> Imprimir / PDF</a>
            <a href="{{ route('cobros.create', ['presupuesto' => $p->id]) }}" class="btn"><x-icon name="dollar" :size="16" /> Registrar pago</a>
            @if ($puedeEditar)
                <a href="{{ route('presupuestos.edit', $p) }}" class="btn"><x-icon name="pencil" :size="16" /> Editar</a>
                <form method="POST" action="{{ route('presupuestos.destroy', $p) }}" data-confirm="¿Eliminar el presupuesto N° {{ $p->numero() }}? Los pagos registrados quedan, pero sin presupuesto.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-soft"><x-icon name="trash" :size="16" /> Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-stats stats-money" style="margin-bottom:14px">
        <div class="card stat-card">
            <span class="icon-chip"><x-icon name="calculator" /></span>
            <div><div class="stat-value">{{ $p->dinero($p->total) }}</div><div class="stat-label">Total presupuestado</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip green"><x-icon name="check-circle" /></span>
            <div><div class="stat-value">{{ $p->dinero($cobrado) }}</div><div class="stat-label">Cobrado</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip amber"><x-icon name="clock" /></span>
            <div><div class="stat-value">{{ $p->dinero($saldo) }}</div><div class="stat-label">Saldo</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip sky"><x-icon name="calendar" /></span>
            <div><div class="stat-value">{{ $p->validoHasta()->format('d/m/Y') }}</div><div class="stat-label">Válido hasta ({{ $p->validez_dias }} días)</div></div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm amber"><x-icon name="list" :size="16" /></span>
                <div><h2>Ítems</h2><p>Emitido el {{ $p->fecha->format('d/m/Y') }}{{ $p->user ? ' por '.$p->user->name : '' }}</p></div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Descripción</th><th class="num">Cant.</th><th class="num">Precio</th><th class="num">Subtotal</th></tr></thead>
                    <tbody>
                    @foreach ($p->items as $item)
                        <tr>
                            <td>{{ $item->descripcion }}</td>
                            <td class="num">{{ $item->cantidadTexto() }}</td>
                            <td class="num">{{ $p->dinero($item->precio, false) }}</td>
                            <td class="num">{{ $p->dinero($item->subtotal, false) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="3"><strong>Total</strong></td><td class="num"><strong>{{ $p->dinero($p->total) }}</strong></td></tr></tfoot>
                </table>
            </div>
            @if ($p->observaciones)
                <div class="card-body">
                    <div class="label">Observaciones</div>
                    <p class="lote-descripcion" style="margin:0">{{ $p->observaciones }}</p>
                </div>
            @endif
        </div>

        <div style="display:flex;flex-direction:column;gap:14px">
            <div class="card">
                <div class="card-head">
                    <span class="icon-chip sm"><x-icon name="user" :size="16" /></span>
                    <div><h2>Cliente</h2></div>
                </div>
                <div class="card-body">
                    <ul class="summary">
                        <li><span>Nombre</span><strong>{{ $p->cliente->nombre_completo }}</strong></li>
                        <li><span>Documento</span><strong>{{ $p->cliente->documento }}</strong></li>
                        @if ($p->cliente->telefono)<li><span>Teléfono</span><strong>{{ $p->cliente->telefono }}</strong></li>@endif
                    </ul>
                </div>
            </div>

            @if ($puedeEditar)
                <div class="card">
                    <div class="card-head">
                        <span class="icon-chip sm green"><x-icon name="check" :size="16" /></span>
                        <div><h2>Estado</h2><p>Marcá si el cliente lo aceptó o lo rechazó.</p></div>
                    </div>
                    <div class="card-body" style="display:flex;gap:8px;flex-wrap:wrap">
                        @foreach (Presupuesto::ESTADOS as $clave => $e)
                            <form method="POST" action="{{ route('presupuestos.estado', $p) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="estado" value="{{ $clave }}">
                                <button type="submit" @class(['btn btn-sm', 'btn-primary' => $p->estado === $clave]) @disabled($p->estado === $clave)>{{ $e['nombre'] }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <div class="card-head">
            <span class="icon-chip sm green"><x-icon name="dollar" :size="16" /></span>
            <div><h2>Pagos de este presupuesto</h2></div>
            <div class="right"><a href="{{ route('cobros.create', ['presupuesto' => $p->id]) }}" class="btn btn-sm"><x-icon name="plus" :size="14" /> Registrar pago</a></div>
        </div>
        @if ($p->cobros->isEmpty())
            <div class="card-body"><p class="muted" style="margin:0">Todavía no hay pagos registrados para este presupuesto.</p></div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Fecha</th><th>Concepto</th><th class="hide-sm">Medio</th><th class="hide-sm">Comprobante</th><th class="num">Monto</th></tr></thead>
                    <tbody>
                    @foreach ($p->cobros as $c)
                        <tr>
                            <td>{{ $c->fecha->format('d/m/Y') }}</td>
                            <td>{{ $c->concepto }}</td>
                            <td class="hide-sm">{{ $c->medioNombre() }}</td>
                            <td class="hide-sm">{{ $c->comprobante ?: '—' }}</td>
                            <td class="num"><strong>{{ $c->dinero() }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
