@extends('layouts.panel')

@php $editing = $cliente->exists; @endphp

@section('title', $editing ? 'Editar cliente' : 'Nuevo cliente')

@section('breadcrumb')
    <a href="{{ route('clientes.index') }}">Clientes</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? $cliente->nombre_completo : 'Nuevo cliente' }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar cliente' : 'Nuevo cliente' }}</h1>
            <p>{{ $editing ? 'Actualiza los datos del cliente.' : 'Completa los datos para registrar un cliente.' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('clientes.update', $cliente) : route('clientes.store') }}" class="card">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="id-card" :size="16" /></span> Datos personales</h3>
            <div class="form-row-3">
                <div class="field">
                    <label for="documento">Documento</label>
                    <div class="input-icon">
                        <x-icon name="id-card" :size="16" />
                        <input type="text" id="documento" name="documento" value="{{ old('documento', $cliente->documento) }}" required maxlength="30" autofocus @class(['is-invalid' => $errors->has('documento')])>
                    </div>
                    @error('documento')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required maxlength="100" @class(['is-invalid' => $errors->has('nombre')])>
                    @error('nombre')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="apellido">Apellido</label>
                    <input type="text" id="apellido" name="apellido" value="{{ old('apellido', $cliente->apellido) }}" required maxlength="100" @class(['is-invalid' => $errors->has('apellido')])>
                    @error('apellido')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm green"><x-icon name="phone" :size="16" /></span> Contacto</h3>
            <div class="form-row-3">
                <div class="field">
                    <label for="telefono">Teléfono <span class="optional">(opcional)</span></label>
                    <div class="input-icon">
                        <x-icon name="phone" :size="16" />
                        <input type="text" id="telefono" name="telefono" value="{{ old('telefono', $cliente->telefono) }}" maxlength="30" inputmode="tel" @class(['is-invalid' => $errors->has('telefono')])>
                    </div>
                    @error('telefono')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field span-2">
                    <label for="direccion">Dirección <span class="optional">(opcional)</span></label>
                    <div class="input-icon">
                        <x-icon name="map-pin" :size="16" />
                        <input type="text" id="direccion" name="direccion" value="{{ old('direccion', $cliente->direccion) }}" maxlength="255" @class(['is-invalid' => $errors->has('direccion')])>
                    </div>
                    @error('direccion')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        @php
            $grupoEmpresas = \App\Support\Empresa::delGrupo();
            $empresasUsuario = \App\Support\Empresa::permitidas();
        @endphp
        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm amber"><x-icon name="layers" :size="16" /></span> Empresa</h3>
            @if (count($grupoEmpresas) > 1)
                <input type="hidden" name="_empresas" value="1">
                <p class="form-hint">Marcá en qué empresas es cliente. La Reserva, Los Olivos y Jurídico comparten la cartera de clientes.</p>
                <div class="emp-opciones">
                    @foreach ($grupoEmpresas as $slug)
                        @php
                            $e = \App\Support\Empresa::datos($slug);
                            $sinAcceso = ! in_array($slug, $empresasUsuario, true);
                        @endphp
                        <label @class(['emp-opcion', 'sin-acceso' => $sinAcceso]) style="--c: {{ $e['color'] }}" @if ($sinAcceso) title="No tenés acceso a {{ $e['nombre'] }}" @endif>
                            {{-- Sin acceso: se muestra pero no se envía (el servidor conserva lo que tenía). --}}
                            <input type="checkbox" @unless ($sinAcceso) name="empresas[]" @endunless value="{{ $slug }}"
                                @checked(in_array($slug, $sinAcceso ? $empresasCliente : old('empresas', $empresasCliente), true)) @disabled($sinAcceso)>
                            <span class="emp-check"><x-icon name="check" :size="13" /></span>
                            <span class="emp-texto"><strong>{{ $e['nombre'] }}</strong><small>{{ $sinAcceso ? 'Sin acceso' : $e['descripcion'] }}</small></span>
                        </label>
                    @endforeach
                </div>
                @error('empresas')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
            @else
                <p class="form-hint" style="margin:0"><x-empresa-badge :slug="$grupoEmpresas[0]" /> Cliente exclusivo de {{ \App\Support\Empresa::nombre($grupoEmpresas[0]) }}: no se comparte con las demás empresas.</p>
            @endif
        </div>

        <div class="card-foot">
            <a href="{{ route('clientes.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary"><x-icon name="save" :size="16" /> {{ $editing ? 'Guardar cambios' : 'Registrar cliente' }}</button>
        </div>
    </form>
@endsection
