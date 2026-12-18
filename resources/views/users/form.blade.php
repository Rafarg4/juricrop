@extends('layouts.panel')

@php
    $editing = $user->exists;
    $isSelf = $editing && $user->is(auth()->user());
@endphp

@section('title', $editing ? 'Editar usuario' : 'Nuevo usuario')

@section('breadcrumb')
    <a href="{{ route('users.index') }}">Usuarios</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? $user->name : 'Nuevo usuario' }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar usuario' : 'Nuevo usuario' }}</h1>
            <p>{{ $editing ? 'Actualiza los datos y permisos de este usuario.' : 'Da acceso al panel a una nueva persona.' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="card">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="user" :size="16" /></span> Datos personales</h3>
            <div class="form-row">
                <div class="field">
                    <label for="name">Nombre</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required @class(['is-invalid' => $errors->has('name')])>
                    @error('name')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <div class="input-icon">
                        <x-icon name="mail" :size="16" />
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="off" @class(['is-invalid' => $errors->has('email')])>
                    </div>
                    @error('email')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm amber"><x-icon name="shield" :size="16" /></span> Permisos</h3>
            <div class="form-row">
                <div class="field">
                    <label for="role_id">Rol</label>
                    <select id="role_id" name="role_id" required @disabled($isSelf) @class(['is-invalid' => $errors->has('role_id')])>
                        <option value="">Selecciona un rol</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                    @if ($isSelf)
                        <input type="hidden" name="role_id" value="{{ $user->role_id }}">
                        <div class="help">No puedes cambiar tu propio rol.</div>
                    @else
                        <div class="help"><b>Administrador:</b> gestiona usuarios y roles. <b>Desarrollador:</b> accede al panel sin gestión de usuarios.</div>
                    @endif
                </div>
                <div class="field">
                    <span class="label">Acceso</span>
                    <input type="hidden" name="active" value="{{ $isSelf ? 1 : 0 }}">
                    <label class="switch" style="margin-top:8px">
                        <input type="checkbox" name="active" value="1" @checked(old('active', $user->active)) @disabled($isSelf)>
                        <span class="track"></span>
                        Usuario activo
                    </label>
                    <div class="help">Los usuarios inactivos no pueden ingresar al panel.</div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm rose"><x-icon name="lock" :size="16" /></span> Contraseña</h3>
            <div class="form-row">
                <div class="field">
                    <label for="password">Contraseña @if ($editing)<span class="optional">(dejar vacía para no cambiarla)</span>@endif</label>
                    <input type="password" id="password" name="password" @required(! $editing) autocomplete="new-password" @class(['is-invalid' => $errors->has('password')])>
                    @error('password')
                        <div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>
                    @else
                        <div class="help">Mínimo 8 caracteres.</div>
                    @enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Repetir contraseña</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" @required(! $editing) autocomplete="new-password">
                </div>
            </div>
        </div>

        <div class="card-foot">
            <a href="{{ route('users.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary"><x-icon name="save" :size="16" /> {{ $editing ? 'Guardar cambios' : 'Crear usuario' }}</button>
        </div>
    </form>
@endsection
