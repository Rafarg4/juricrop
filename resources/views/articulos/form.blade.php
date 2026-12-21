@extends('layouts.panel')

@php
    use App\Models\ArticuloLey;
    $editing = $articulo->exists;
    $err = fn ($campo) => $errors->has($campo);
@endphp

@section('title', $editing ? 'Editar artículo' : 'Nuevo artículo')

@section('breadcrumb')
    <a href="{{ route('articulos.index') }}">Artículos</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? \Illuminate\Support\Str::limit($articulo->nombre, 50) : 'Nuevo artículo' }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar artículo' : 'Nuevo artículo' }}</h1>
            <p>{{ $editing ? 'Actualizá el artículo y su documento.' : 'Cargá un artículo jurídico con su documento para el público.' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('articulos.update', $articulo) : route('articulos.store') }}" class="card" enctype="multipart/form-data">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="file-text" :size="16" /></span> Artículo</h3>
            <div class="field">
                <label for="nombre">Título</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $articulo->nombre) }}" required maxlength="1000" autofocus placeholder="Ej.: Derecho Comercial: Nuevos Criterios" @class(['is-invalid' => $err('nombre')])>
                @error('nombre')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="10" required @class(['is-invalid' => $err('descripcion')])>{{ old('descripcion', $articulo->descripcion) }}</textarea>
                @error('descripcion')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
            </div>
            <div class="form-row-3">
                <div class="field">
                    <label for="abogado">Abogado / autor</label>
                    <div class="input-icon">
                        <x-icon name="user" :size="16" />
                        <input type="text" id="abogado" name="abogado" value="{{ old('abogado', $articulo->abogado) }}" required maxlength="255" @class(['is-invalid' => $err('abogado')])>
                    </div>
                    @error('abogado')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="fecha_creacion">Fecha de publicación</label>
                    <input type="datetime-local" id="fecha_creacion" name="fecha_creacion" value="{{ old('fecha_creacion', $articulo->fecha_creacion?->format('Y-m-d\TH:i')) }}" required @class(['is-invalid' => $err('fecha_creacion')])>
                    @error('fecha_creacion')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado" required @class(['is-invalid' => $err('estado')])>
                        @foreach (ArticuloLey::ESTADOS as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(old('estado', $articulo->estado) === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint" style="margin:4px 0 0">Los inactivos no se muestran al público.</p>
                    @error('estado')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm green"><x-icon name="download" :size="16" /></span> Documento</h3>
            <div class="field">
                <label for="documento">Documento adjunto <span class="optional">(PDF, Word, ODT, RTF, TXT o imagen · máx. 20 MB)</span></label>
                @if ($articulo->documento)
                    <div class="text-2" style="font-size:13px;margin-bottom:8px;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                        <a href="{{ $articulo->documento_url }}" target="_blank" rel="noopener"><x-icon name="download" :size="14" /> {{ $articulo->documento }}</a>
                        <label class="checkbox"><input type="checkbox" name="quitar_documento" value="1"> Quitar documento</label>
                    </div>
                @endif
                <input type="file" id="documento" name="documento" accept=".pdf,.doc,.docx,.odt,.rtf,.txt,image/*" @class(['is-invalid' => $err('documento')])>
                @if ($articulo->documento)<p class="form-hint" style="margin:4px 0 0">Si subís uno nuevo, reemplaza al actual.</p>@endif
                @error('documento')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card-foot">
            <a href="{{ $editing ? route('articulos.show', $articulo) : route('articulos.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary"><x-icon name="save" :size="16" /> {{ $editing ? 'Guardar cambios' : 'Publicar artículo' }}</button>
        </div>
    </form>
@endsection
