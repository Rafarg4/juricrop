@extends('layouts.panel')

@section('title', 'Roles')

@php
    $perms = [
        'Acceder al panel' => fn ($r) => true,
        'Cargar clientes, ventas y pagos' => fn ($r) => true,
        'Editar y eliminar registros' => fn ($r) => $r->slug !== \App\Models\Role::CARGA,
        'Anular pagos y condonar mora' => fn ($r) => $r->veTodasLasEmpresas(),
        'Ver todas las empresas' => fn ($r) => $r->veTodasLasEmpresas(),
        'Gestionar usuarios' => fn ($r) => $r->veTodasLasEmpresas(),
        'Gestionar roles' => fn ($r) => $r->veTodasLasEmpresas(),
        'Configuración del sistema (migraciones)' => fn ($r) => $r->slug === \App\Models\Role::DEVELOPER,
    ];
@endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>Roles</h1>
            <p>Definen qué puede hacer cada usuario dentro del panel.</p>
        </div>
        <div class="actions">
            <a href="{{ route('roles.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Nuevo rol</a>
        </div>
    </div>

    <div class="grid grid-roles">
        @foreach ($roles as $role)
            <div class="card role-card">
                <div class="card-body">
                    <div class="top">
                        <span @class(['icon-chip', 'amber' => $role->tone() === 'dev', 'sky' => $role->tone() === 'sky'])><x-icon :name="$role->icon()" /></span>
                        <div>
                            <h3>{{ $role->name }}</h3>
                            @if ($role->isSystem())
                                <span class="pill"><x-icon name="lock" /> Rol del sistema</span>
                            @endif
                        </div>
                        <div class="total">
                            <div class="stat-value">{{ $role->users_count }}</div>
                            <div class="stat-label">{{ $role->users_count === 1 ? 'usuario' : 'usuarios' }}</div>
                        </div>
                    </div>
                    <p class="desc" style="margin-top:12px">{{ $role->description ?: 'Sin descripción.' }}</p>

                    <ul class="perm-list">
                        @foreach ($perms as $label => $check)
                            @php $ok = $check($role); @endphp
                            <li @class(['off' => ! $ok])>
                                <x-icon :name="$ok ? 'check' : 'minus'" :size="15" @class(['yes' => $ok, 'no' => ! $ok]) /> {{ $label }}
                            </li>
                        @endforeach
                    </ul>

                    <ul class="members">
                        @forelse ($role->users->take(4) as $u)
                            <li>
                                <x-avatar :user="$u" />
                                <div>
                                    <div class="name">{{ $u->name }}</div>
                                    <div class="sub">{{ $u->email }}</div>
                                </div>
                            </li>
                        @empty
                            <li class="muted">Sin usuarios asignados.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="card-foot">
                    <a href="{{ route('users.index', ['role' => $role->id]) }}" class="btn btn-sm btn-ghost">
                        <x-icon name="users" :size="15" /> Ver usuarios
                    </a>
                    <div style="display:flex;gap:4px">
                        <a href="{{ route('roles.edit', $role) }}" class="btn-icon" title="Editar" aria-label="Editar"><x-icon name="pencil" :size="16" /></a>
                        @unless ($role->isSystem())
                            <form method="POST" action="{{ route('roles.destroy', $role) }}" data-confirm="¿Eliminar el rol {{ $role->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-icon danger" title="Eliminar" aria-label="Eliminar"><x-icon name="trash" :size="16" /></button>
                            </form>
                        @endunless
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
