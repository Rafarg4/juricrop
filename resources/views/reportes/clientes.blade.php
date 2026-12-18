@extends('layouts.panel')

@section('title', 'Estado de cuenta por cliente')

@section('breadcrumb')
    <a href="{{ route('reportes.index') }}">Reportes</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">Estado de cuenta por cliente</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Estado de cuenta por cliente</h1>
            <p>Elige un cliente para ver sus ventas, sus pagos y sacar su extracto.</p>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por documento, nombre o apellido..." autofocus>
            </div>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '')
                <a href="{{ route('reportes.clientes') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($clientes->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="contact" /></span>
                <h3>Sin resultados</h3>
                <p>No se encontraron clientes.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Cliente</th><th>Documento</th><th class="hide-sm">Teléfono</th><th>Ventas</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($clientes as $c)
                        <tr>
                            <td>
                                <a href="{{ route('reportes.cliente', $c) }}" class="row-link cell-main">
                                    <div class="avatar sky">{{ mb_strtoupper(mb_substr($c->nombre, 0, 1).mb_substr($c->apellido, 0, 1)) }}</div>
                                    <div class="title">{{ $c->apellido }}, {{ $c->nombre }}</div>
                                </a>
                            </td>
                            <td><span class="pill"><x-icon name="id-card" /> {{ $c->documento }}</span></td>
                            <td class="hide-sm text-2">{{ $c->telefono ?: '—' }}</td>
                            <td>{{ $c->ventas_count }}</td>
                            <td class="actions">
                                <a href="{{ route('reportes.cliente', $c) }}" class="btn btn-sm">Ver estado de cuenta</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$clientes" />
        @endif
    </div>
@endsection
