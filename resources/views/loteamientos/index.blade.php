@extends('layouts.panel')

@section('title', 'Loteamiento')

@php use App\Models\Loteamiento; @endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>Loteamiento <x-empresa-badge slug="los-olivos" class="lg" /></h1>
            <p>
                {{ $total }} {{ $total === 1 ? 'lote registrado' : 'lotes registrados' }}
                @foreach (Loteamiento::DISPONIBILIDADES as $clave => $d)
                    · {{ $conteo[$clave] ?? 0 }} {{ mb_strtolower($d['nombre']) }}{{ ($conteo[$clave] ?? 0) === 1 ? '' : 's' }}
                @endforeach
            </p>
        </div>
        <div class="actions">
            <a href="{{ route('loteamientos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo lote</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por título, ubicación o descripción...">
            </div>
            <select name="disponibilidad" onchange="this.form.submit()" aria-label="Disponibilidad">
                <option value="">Todas</option>
                @foreach (Loteamiento::DISPONIBILIDADES as $clave => $d)
                    <option value="{{ $clave }}" @selected($disponibilidad === $clave)>{{ $d['nombre'] }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '' || $disponibilidad !== '')
                <a href="{{ route('loteamientos.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($lotes->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="map-pin" /></span>
                @if ($search !== '' || $disponibilidad !== '')
                    <h3>Sin resultados</h3>
                    <p>No hay lotes que coincidan con la búsqueda.</p>
                @else
                    <h3>Aún no hay lotes</h3>
                    <p>Registrá el primer lote del loteamiento.</p>
                @endif
                <a href="{{ route('loteamientos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo lote</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>Lote</th><th>Precio</th><th>Disponibilidad</th><th class="hide-sm">Ubicación</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($lotes as $l)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    @if ($l->imagen_principal)
                                        <img src="{{ $l->urlArchivo($l->imagen_principal) }}" alt="" loading="lazy" width="44" height="44"
                                             style="width:44px;height:44px;border-radius:10px;object-fit:cover;flex:none;background:#f1f5f9"
                                             onerror="this.style.visibility='hidden'">
                                    @else
                                        <span class="icon-chip sm"><x-icon name="map-pin" :size="16" /></span>
                                    @endif
                                    <div>
                                        <a href="{{ route('loteamientos.show', $l) }}" class="title" style="color:inherit">{{ $l->titulo }}</a>
                                        <div class="sub">
                                            #{{ $l->id }}
                                            @if ($l->imagenes_count) · {{ $l->imagenes_count }} {{ $l->imagenes_count === 1 ? 'foto' : 'fotos' }} @endif
                                            @if ($l->amenities) · {{ count($l->amenities) }} comodidades @endif
                                            @if ($l->video) · <x-icon name="eye" :size="12" /> con video @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td style="white-space:nowrap"><strong>{{ $l->precio_formateado }}</strong></td>
                            <td>@include('loteamientos._estado', ['lote' => $l])</td>
                            <td class="hide-sm text-2">
                                {{ ucfirst($l->ubicacion) }}
                                @if ($l->latitud && $l->longitud)
                                    <a href="https://www.google.com/maps?q={{ $l->latitud }},{{ $l->longitud }}" target="_blank" rel="noopener" class="text-2" title="Ver en el mapa"><x-icon name="map" :size="14" /></a>
                                @endif
                            </td>
                            <td class="actions">
                                <a href="{{ route('loteamientos.show', $l) }}" class="btn-icon" title="Ver" aria-label="Ver"><x-icon name="eye" :size="16" /></a>
                                @if (auth()->user()->puedeEditar())
                                    <a href="{{ route('loteamientos.edit', $l) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                                    <form method="POST" action="{{ route('loteamientos.destroy', $l) }}" data-confirm="¿Eliminar el lote «{{ $l->titulo }}»?">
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
            <x-pagination :paginator="$lotes" />
        @endif
    </div>
@endsection
