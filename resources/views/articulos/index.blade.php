@extends('layouts.panel')

@section('title', 'Artículos')

@php use App\Models\ArticuloLey; @endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>Artículos <x-empresa-badge slug="juridico" class="lg" /></h1>
            <p>{{ $total }} {{ $total === 1 ? 'artículo' : 'artículos' }} · {{ $activos }} {{ $activos === 1 ? 'activo' : 'activos' }} · {{ $totalComentarios }} {{ $totalComentarios === 1 ? 'comentario' : 'comentarios' }} del público.</p>
        </div>
        <div class="actions">
            <a href="{{ route('articulos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo artículo</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por título, abogado o descripción...">
            </div>
            <select name="estado" onchange="this.form.submit()" aria-label="Estado">
                <option value="">Todos</option>
                @foreach (ArticuloLey::ESTADOS as $clave => $nombre)
                    <option value="{{ $clave }}" @selected($estado === $clave)>{{ $nombre }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '' || $estado !== '')
                <a href="{{ route('articulos.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($articulos->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="file-text" /></span>
                @if ($search !== '' || $estado !== '')
                    <h3>Sin resultados</h3>
                    <p>No hay artículos que coincidan con la búsqueda.</p>
                @else
                    <h3>Aún no hay artículos</h3>
                    <p>Publicá el primer artículo jurídico.</p>
                @endif
                <a href="{{ route('articulos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo artículo</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>Artículo</th><th class="hide-sm">Abogado</th><th>Calificación</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($articulos as $a)
                        <tr>
                            <td style="max-width:460px">
                                <div class="cell-main">
                                    <span class="icon-chip sm"><x-icon name="file-text" :size="16" /></span>
                                    <div style="min-width:0">
                                        <a href="{{ route('articulos.show', $a) }}" class="title" style="color:inherit;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $a->nombre }}</a>
                                        <div class="sub">
                                            {{ $a->fecha_creacion?->format('d/m/Y') }}
                                            @if ($a->documento) · <x-icon name="download" :size="12" /> {{ strtoupper(pathinfo($a->documento, PATHINFO_EXTENSION)) }} @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="hide-sm text-2">{{ $a->abogado }}</td>
                            <td style="white-space:nowrap">
                                @if ($a->comentarios_count)
                                    @include('articulos._estrellas', ['valor' => $a->comentarios_avg_calificacion])
                                    <div class="sub text-2" style="font-size:12px">{{ number_format((float) $a->comentarios_avg_calificacion, 1, ',', '') }} · {{ $a->comentarios_count }} {{ $a->comentarios_count === 1 ? 'comentario' : 'comentarios' }}</div>
                                @else
                                    <span class="muted" style="font-size:13px">Sin comentarios</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $a->estado === 'ACTIVO' ? 'badge-green' : 'badge-gray' }}">{{ ArticuloLey::ESTADOS[$a->estado] ?? $a->estado }}</span></td>
                            <td class="actions">
                                <a href="{{ route('articulos.show', $a) }}" class="btn-icon" title="Ver y comentarios" aria-label="Ver"><x-icon name="eye" :size="16" /></a>
                                @if (auth()->user()->puedeEditar())
                                    <a href="{{ route('articulos.edit', $a) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                                    <form method="POST" action="{{ route('articulos.destroy', $a) }}" data-confirm="¿Eliminar el artículo «{{ \Illuminate\Support\Str::limit($a->nombre, 60) }}», sus {{ $a->comentarios_count }} comentarios y su documento?">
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
            <x-pagination :paginator="$articulos" />
        @endif
    </div>
@endsection
