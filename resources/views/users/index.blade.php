@extends('layouts.panel')

@section('title', 'Usuarios')

@section('content')
    <div class="page-header">
        <div>
            <h1>Usuarios</h1>
            <p>Personas con acceso al panel de administración.</p>
        </div>
        <div class="actions">
            <a href="{{ route('users.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo usuario</a>
        </div>
    </div>

    @if ($sinDesarrollador)
        <div class="alert alert-info dev-aviso">
            <x-icon name="code" />
            <div>
                <strong>Todavía no hay ningún desarrollador.</strong>
                El desarrollador tiene todo lo del administrador y además la sección <strong>Configuración</strong>, desde donde se aplican las migraciones de la base de datos.
            </div>
            <form method="POST" action="{{ route('users.hacerme-desarrollador') }}"
                  data-confirm="¿Convertirte en desarrollador? Después solo un desarrollador podrá asignar ese rol.">
                @csrf
                <button type="submit" class="btn btn-primary"><x-icon name="code" :size="16" /> Convertirme en desarrollador</button>
            </form>
        </div>
    @endif

    <div class="card">
        <form method="GET" class="toolbar">
            <div class="input-icon">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por nombre o correo...">
            </div>
            <select name="role" onchange="this.form.submit()">
                <option value="">Todos los roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" @selected(request('role') == $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Buscar</button>
            @if ($search !== '' || request()->filled('role'))
                <a href="{{ route('users.index') }}" class="btn btn-ghost"><x-icon name="x" :size="16" /> Limpiar</a>
            @endif
        </form>

        @if ($users->isEmpty())
            <div class="empty">
                <span class="icon-chip"><x-icon name="users" /></span>
                <h3>No se encontraron usuarios</h3>
                <p>Prueba con otra búsqueda o crea un usuario nuevo.</p>
                <a href="{{ route('users.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo usuario</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>Usuario</th><th>Rol</th><th class="hide-sm">Empresas</th><th class="hide-sm">Estado</th><th class="hide-sm">Alta</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <x-avatar :user="$u" />
                                    <div>
                                        <div class="title">{{ $u->name }} @if ($u->is(auth()->user()))<span class="muted" style="font-weight:400">(tú)</span>@endif</div>
                                        <div class="sub">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><x-role-badge :role="$u->role" /></td>
                            <td class="hide-sm">
                                @if ($u->isAdmin())
                                    <span class="muted">Todas</span>
                                @elseif (($empresasDe = $u->empresas()) === [])
                                    <span class="badge badge-gray"><span class="dot"></span> Sin empresas</span>
                                @else
                                    <div class="emp-badges">@foreach ($empresasDe as $slug)<x-empresa-badge :slug="$slug" />@endforeach</div>
                                @endif
                            </td>
                            <td class="hide-sm">
                                @if ($u->active)
                                    <span class="badge badge-green"><span class="dot"></span> Activo</span>
                                @else
                                    <span class="badge badge-gray"><span class="dot"></span> Inactivo</span>
                                @endif
                            </td>
                            <td class="hide-sm text-2">{{ $u->created_at?->format('d/m/Y') }}</td>
                            <td class="actions">
                                @if ($u->isDeveloper() && ! auth()->user()->isDeveloper())
                                    <span class="muted" style="font-size:12px" title="Solo un desarrollador puede modificarlo">Protegido</span>
                                @else
                                <a href="{{ route('users.edit', $u) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('users.destroy', $u) }}" data-confirm="¿Eliminar a {{ $u->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon danger" title="Eliminar" aria-label="Eliminar"><x-icon name="trash" :size="16" /></button>
                                    </form>
                                @endunless
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$users" />
        @endif
    </div>
@endsection
