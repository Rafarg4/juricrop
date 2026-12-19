@extends('layouts.panel')

@section('title', 'Clientes')

@section('content')
    @php
        $empresa = \App\Support\Empresa::actual();
        $compartida = count(\App\Support\Empresa::delGrupo()) > 1;
    @endphp
    <div class="page-header">
        <div>
            <h1>Clientes <x-empresa-badge :slug="$empresa" class="lg" /></h1>
            <p>{{ $total }} {{ $total === 1 ? 'cliente registrado' : 'clientes registrados' }} en {{ \App\Support\Empresa::nombre() }}{{ $compartida ? ' · cartera compartida con '.collect(\App\Support\Empresa::delGrupo())->reject(fn ($e) => $e === $empresa)->map(fn ($e) => \App\Support\Empresa::nombre($e))->join(', ', ' y ') : ' · cartera propia' }}.</p>
        </div>
        <div class="actions">
            <a href="{{ route('clientes.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo cliente</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por documento, nombre, apellido o teléfono...">
            </div>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '')
                <a href="{{ route('clientes.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($clientes->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="contact" /></span>
                @if ($search !== '')
                    <h3>Sin resultados</h3>
                    <p>No hay clientes que coincidan con "{{ $search }}".</p>
                @else
                    <h3>Aún no hay clientes</h3>
                    <p>Registra tu primer cliente para empezar.</p>
                @endif
                <a href="{{ route('clientes.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo cliente</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>Cliente</th><th>Documento</th>@if ($compartida)<th>Empresas</th>@endif<th class="hide-sm">Teléfono</th><th class="hide-sm">Dirección</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($clientes as $c)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <div class="avatar sky">{{ mb_strtoupper(mb_substr($c->nombre, 0, 1).mb_substr($c->apellido, 0, 1)) }}</div>
                                    <div>
                                        <div class="title">{{ $c->apellido }}, {{ $c->nombre }}</div>
                                        <div class="sub">Alta {{ $c->created_at?->format('d/m/Y') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="pill"><x-icon name="id-card" /> {{ $c->documento }}</span></td>
                            @if ($compartida)
                                <td><div class="emp-badges">@foreach ($c->empresas() as $e)<x-empresa-badge :slug="$e" />@endforeach</div></td>
                            @endif
                            <td class="hide-sm text-2">
                                @if ($c->telefono)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $c->telefono) }}" class="text-2">{{ $c->telefono }}</a>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="hide-sm text-2">{{ $c->direccion ?: '—' }}</td>
                            <td class="actions">
                                @if ($empresa === \App\Support\Empresa::LA_RESERVA)
                                    <a href="{{ route('reportes.cliente', $c) }}" class="btn-icon" title="Estado de cuenta" aria-label="Estado de cuenta"><x-icon name="file-text" :size="16" /></a>
                                @endif
                                @if (auth()->user()->puedeEditar())
                                <a href="{{ route('clientes.edit', $c) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                                <form method="POST" action="{{ route('clientes.destroy', $c) }}" data-confirm="{{ count($c->empresas()) > 1 ? '¿Quitar a '.$c->nombre_completo.' de '.\App\Support\Empresa::nombre().'? Seguirá registrado en las demás empresas.' : '¿Eliminar al cliente '.$c->nombre_completo.'?' }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-icon danger" title="{{ count($c->empresas()) > 1 ? 'Quitar de esta empresa' : 'Eliminar' }}" aria-label="Eliminar"><x-icon name="trash" :size="16" /></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$clientes" />
        @endif
    </div>
    @if ($enOtras->isNotEmpty())
        <div class="card" style="margin-top:14px">
            <div class="card-head">
                <span class="icon-chip sm amber"><x-icon name="users" :size="16" /></span>
                <div><h2>También en otras empresas</h2><p>Coinciden con "{{ $search }}" pero todavía no son clientes de {{ \App\Support\Empresa::nombre() }}.</p></div>
            </div>
            <div class="table-wrap">
                <table class="table-sm">
                    <thead><tr><th>Cliente</th><th>Documento</th><th>Empresas</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($enOtras as $c)
                        <tr>
                            <td><strong>{{ $c->apellido }}, {{ $c->nombre }}</strong></td>
                            <td><span class="pill"><x-icon name="id-card" /> {{ $c->documento }}</span></td>
                            <td><div class="emp-badges">@foreach ($c->empresas() as $e)<x-empresa-badge :slug="$e" />@endforeach</div></td>
                            <td class="actions">
                                <form method="POST" action="{{ route('clientes.vincular', $c) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary"><x-icon name="plus" :size="14" /> Agregar a {{ \App\Support\Empresa::nombre() }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
