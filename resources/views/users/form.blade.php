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
                        <div class="help"><b>Administrador:</b> acceso total, gestiona usuarios y roles.@if (auth()->user()->isDeveloper()) <b>Desarrollador:</b> todo lo del administrador más la configuración del sistema.@endif <b>Carga de datos:</b> solo agrega clientes, ventas, pagos y seguimientos; no edita ni elimina.</div>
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

        @php
            // Roles que ven todas las empresas (administrador y desarrollador).
            $rolesTodas = $roles->filter->veTodasLasEmpresas()->pluck('id')->map(fn ($id) => (string) $id)->values();
            $empresasMarcadas = old('empresas', $empresasUsuario);
        @endphp
        <div class="form-section" data-empresas-usuario data-roles-todas="{{ $rolesTodas->implode(',') }}">
            <h3 class="form-section-title"><span class="icon-chip sm sky"><x-icon name="layers" :size="16" /></span> Empresas</h3>
            <p class="form-hint">Marcá a qué empresas tiene acceso. Solo va a ver esas empresas en el selector, con sus clientes, ventas y reportes.</p>
            <div class="alert alert-info emp-admin-aviso" @unless ($rolesTodas->contains((string) old('role_id', $user->role_id))) hidden @endunless>
                <x-icon name="shield" />
                <div>Los <strong>administradores</strong> y <strong>desarrolladores</strong> ven todas las empresas, sin importar lo que se marque acá.</div>
            </div>
            <div class="emp-opciones">
                @foreach (\App\Support\Empresa::LISTA as $slug => $e)
                    <label class="emp-opcion" style="--c: {{ $e['color'] }}">
                        <input type="checkbox" name="empresas[]" value="{{ $slug }}" @checked(in_array($slug, $empresasMarcadas, true))>
                        <span class="emp-check"><x-icon name="check" :size="13" /></span>
                        <span class="emp-texto"><strong>{{ $e['nombre'] }}</strong><small>{{ $e['descripcion'] }}</small></span>
                    </label>
                @endforeach
            </div>
            @error('empresas')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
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

    <script>
        // Avisa que el administrador ve todas las empresas cuando se elige ese rol.
        (function () {
            const seccion = document.querySelector('[data-empresas-usuario]');
            const rol = document.getElementById('role_id');
            if (!seccion || !rol) return;
            const aviso = seccion.querySelector('.emp-admin-aviso');
            const todas = seccion.dataset.rolesTodas.split(',');
            const actualizar = () => { aviso.hidden = !todas.includes(rol.value); };
            rol.addEventListener('change', actualizar);
        })();
    </script>
@endsection
