@extends('layouts.panel')

@php $editing = $role->exists; @endphp

@section('title', $editing ? 'Editar rol' : 'Nuevo rol')

@section('breadcrumb')
    <a href="{{ route('roles.index') }}">Roles</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? $role->name : 'Nuevo rol' }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar rol' : 'Nuevo rol' }}</h1>
            <p>{{ $editing ? 'Actualiza el nombre y la descripción del rol.' : 'Crea un rol para agrupar usuarios.' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('roles.update', $role) : route('roles.store') }}" class="card">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="shield" :size="16" /></span> Datos del rol</h3>
            <div class="field">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" value="{{ old('name', $role->name) }}" required @class(['is-invalid' => $errors->has('name')])>
                @error('name')
                    <div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>
                @else
                    @if ($editing)
                        <div class="help">Identificador interno: <code>{{ $role->slug }}</code> (no cambia).</div>
                    @endif
                @enderror
            </div>
            <div class="field">
                <label for="description">Descripción <span class="optional">(opcional)</span></label>
                <textarea id="description" name="description" rows="3" @class(['is-invalid' => $errors->has('description')])>{{ old('description', $role->description) }}</textarea>
                @error('description')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card-foot">
            <a href="{{ route('roles.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary"><x-icon name="save" :size="16" /> {{ $editing ? 'Guardar cambios' : 'Crear rol' }}</button>
        </div>
    </form>
@endsection
