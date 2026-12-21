@extends('layouts.panel')

@section('title', 'Inicio')

@section('content')
    <div class="emp-hero" style="--c: {{ $empresa['color'] }}">
        <span class="emp-ico"><x-icon :name="$empresa['icon']" :size="24" /></span>
        <div>
            <h1>{{ $empresa['nombre'] }}</h1>
            <p>{{ $empresa['descripcion'] }} · {{ $compartida ? 'cartera de clientes compartida con las demás empresas' : 'cartera de clientes propia' }}</p>
        </div>
    </div>

    <div class="grid grid-stats">
        <div class="card stat-card">
            <span class="icon-chip"><x-icon name="contact" /></span>
            <div>
                <div class="stat-value">{{ $totalClientes }}</div>
                <div class="stat-label">{{ $totalClientes === 1 ? 'Cliente' : 'Clientes' }} de {{ $empresa['nombre'] }}</div>
            </div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip green"><x-icon name="user-plus" /></span>
            <div>
                <div class="stat-value">{{ $nuevosMes }}</div>
                <div class="stat-label">Nuevos este mes</div>
            </div>
        </div>
    </div>

    <div class="alert alert-info">
        <x-icon name="sparkles" />
        @if ($empresa['slug'] === \App\Support\Empresa::LOS_OLIVOS)
            <div>Los módulos propios de <strong>{{ $empresa['nombre'] }}</strong>: <a href="{{ route('loteamientos.index') }}"><strong>Loteamiento</strong></a> (lotes y viviendas) y Clientes.</div>
        @elseif ($empresa['slug'] === \App\Support\Empresa::JURIDICO)
            <div>Los módulos propios de <strong>{{ $empresa['nombre'] }}</strong>: <a href="{{ route('articulos.index') }}"><strong>Artículos</strong></a> (publicaciones con documento y comentarios) y Clientes.</div>
        @else
            <div>Los módulos propios de <strong>{{ $empresa['nombre'] }}</strong> están en preparación. Por ahora podés gestionar sus clientes.</div>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <span class="icon-chip sm"><x-icon name="contact" :size="16" /></span>
            <div><h2>Últimos clientes cargados</h2><p>De {{ $empresa['nombre'] }}</p></div>
            <div class="right">
                <a href="{{ route('clientes.create') }}" class="btn btn-sm btn-primary"><x-icon name="plus" :size="14" /> Nuevo cliente</a>
                <a href="{{ route('clientes.index') }}" class="btn btn-sm">Ver todos</a>
            </div>
        </div>
        @if ($recientes->isEmpty())
            <div class="empty" style="padding:30px 24px"><p style="margin:0">Todavía no hay clientes en {{ $empresa['nombre'] }}.</p></div>
        @else
            <div class="table-wrap">
                <table class="table-sm">
                    <thead><tr><th>Cliente</th><th>Documento</th><th class="hide-sm">Teléfono</th><th>Alta</th></tr></thead>
                    <tbody>
                    @foreach ($recientes as $c)
                        <tr>
                            <td>
                                @if (auth()->user()->puedeEditar())
                                    <a href="{{ route('clientes.edit', $c) }}"><strong>{{ $c->apellido }}, {{ $c->nombre }}</strong></a>
                                @else
                                    <strong>{{ $c->apellido }}, {{ $c->nombre }}</strong>
                                @endif
                            </td>
                            <td>{{ $c->documento }}</td>
                            <td class="hide-sm text-2">{{ $c->telefono ?: '—' }}</td>
                            <td class="text-2">{{ $c->created_at?->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
