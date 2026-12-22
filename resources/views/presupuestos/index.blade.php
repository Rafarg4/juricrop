@extends('layouts.panel')

@section('title', 'Presupuestos')

@php use App\Models\Presupuesto; @endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>Presupuestos <x-empresa-badge slug="juridico" class="lg" /></h1>
            <p>
                {{ $total }} {{ $total === 1 ? 'presupuesto' : 'presupuestos' }}
                @foreach (Presupuesto::ESTADOS as $clave => $e)
                    · {{ $conteo[$clave] ?? 0 }} {{ mb_strtolower($e['nombre']) }}{{ ($conteo[$clave] ?? 0) === 1 ? '' : 's' }}
                @endforeach
            </p>
        </div>
        <div class="actions">
            <a href="{{ route('presupuestos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo presupuesto</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por N°, asunto o cliente...">
            </div>
            <select name="estado" onchange="this.form.submit()" aria-label="Estado">
                <option value="">Todos</option>
                @foreach (Presupuesto::ESTADOS as $clave => $e)
                    <option value="{{ $clave }}" @selected($estado === $clave)>{{ $e['nombre'] }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '' || $estado !== '')
                <a href="{{ route('presupuestos.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($presupuestos->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="calculator" /></span>
                @if ($search !== '' || $estado !== '')
                    <h3>Sin resultados</h3>
                    <p>No hay presupuestos que coincidan con la búsqueda.</p>
                @else
                    <h3>Aún no hay presupuestos</h3>
                    <p>Creá el primero eligiendo un cliente.</p>
                @endif
                <a href="{{ route('presupuestos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo presupuesto</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>N°</th><th>Cliente</th><th class="hide-sm">Asunto</th><th class="hide-sm">Fecha</th><th class="num">Total</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($presupuestos as $p)
                        <tr>
                            <td><a href="{{ route('presupuestos.show', $p) }}" class="title" style="color:inherit">{{ $p->numero() }}</a></td>
                            <td>{{ $p->cliente->apellido }}, {{ $p->cliente->nombre }}</td>
                            <td class="hide-sm text-2">{{ \Illuminate\Support\Str::limit($p->asunto, 50) }}</td>
                            <td class="hide-sm">{{ $p->fecha->format('d/m/Y') }}</td>
                            <td class="num"><strong>{{ $p->dinero($p->total) }}</strong></td>
                            <td><span class="badge {{ $p->estadoBadge() }}">{{ $p->estadoNombre() }}</span></td>
                            <td class="actions">
                                <a href="{{ route('presupuestos.show', $p) }}" class="btn-icon" title="Ver" aria-label="Ver"><x-icon name="eye" :size="16" /></a>
                                <a href="{{ route('presupuestos.imprimir', $p) }}" class="btn-icon" title="Imprimir / PDF" aria-label="Imprimir / PDF" target="_blank"><x-icon name="printer" :size="16" /></a>
                                @if (auth()->user()->puedeEditar())
                                    <a href="{{ route('presupuestos.edit', $p) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$presupuestos" />
        @endif
    </div>
@endsection
