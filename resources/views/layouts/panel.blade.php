<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Panel') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    @stack('styles')
</head>
<body>
@php
    $authUser = auth()->user();
    $siteName = config('app.name');
    $empresaActual = \App\Support\Empresa::datos();
    $esReserva = $empresaActual['slug'] === \App\Support\Empresa::LA_RESERVA;
    $esOlivos = $empresaActual['slug'] === \App\Support\Empresa::LOS_OLIVOS;
    $esJuridico = $empresaActual['slug'] === \App\Support\Empresa::JURIDICO;
@endphp
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-head">
            <div class="brand-logo">{{ mb_strtoupper(mb_substr($siteName, 0, 1)) }}</div>
            <div>
                <div class="brand-name">{{ $siteName }}</div>
                <div class="brand-sub">Panel de administración</div>
            </div>
        </div>

        @php $empresasUsuario = \App\Support\Empresa::permitidas(); @endphp
        @if (count($empresasUsuario) > 1)
        <details class="emp-switch" style="--c: {{ $empresaActual['color'] }}">
            <summary title="Cambiar de empresa">
                <span class="emp-ico"><x-icon :name="$empresaActual['icon']" :size="16" /></span>
                <span class="emp-actual"><small>Empresa</small><strong>{{ $empresaActual['nombre'] }}</strong></span>
                <x-icon name="chevron-right" :size="15" class="chev" />
            </summary>
            <form method="POST" action="{{ route('empresa.cambiar') }}" class="emp-menu">
                @csrf
                @foreach ($empresasUsuario as $slug)
                    @php $e = \App\Support\Empresa::LISTA[$slug]; @endphp
                    <button type="submit" name="empresa" value="{{ $slug }}" style="--c: {{ $e['color'] }}" @class(['activa' => $slug === $empresaActual['slug']])>
                        <span class="emp-ico"><x-icon :name="$e['icon']" :size="14" /></span>
                        <span class="emp-texto"><strong>{{ $e['nombre'] }}</strong><small>{{ $e['descripcion'] }}</small></span>
                        @if ($slug === $empresaActual['slug'])<x-icon name="check" :size="15" class="ok" />@endif
                    </button>
                @endforeach
            </form>
        </details>
        @else
        {{-- Con una sola empresa asignada no hay nada que elegir. --}}
        <div class="emp-switch emp-unica" style="--c: {{ $empresaActual['color'] }}">
            <div class="emp-fija">
                <span class="emp-ico"><x-icon :name="$empresaActual['icon']" :size="16" /></span>
                <span class="emp-actual"><small>Empresa</small><strong>{{ $empresaActual['nombre'] }}</strong></span>
            </div>
        </div>
        @endif

        <nav class="sidebar-nav">
            <a href="{{ route('dashboard') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                <x-icon name="dashboard" /> Inicio
            </a>

            <div class="nav-title">Gestión</div>
            <a href="{{ route('clientes.index') }}" @class(['nav-link', 'active' => request()->routeIs('clientes.*')])>
                <x-icon name="contact" /> Clientes
            </a>
            @if ($esReserva)
            <a href="{{ route('ventas.index') }}" @class(['nav-link', 'active' => request()->routeIs('ventas.*')])>
                <x-icon name="map" /> Ventas de lotes
            </a>
            <a href="{{ route('pagos.index') }}" @class(['nav-link', 'active' => request()->routeIs('pagos.index', 'pagos.recibo')])>
                <x-icon name="dollar" /> Pagos
            </a>
            <a href="{{ route('liquidaciones.index') }}" @class(['nav-link', 'active' => request()->routeIs('liquidaciones.*')])>
                <x-icon name="scale" /> Liquidación
            </a>
            <a href="{{ route('reportes.index') }}" @class(['nav-link', 'active' => request()->routeIs('reportes.*')])>
                <x-icon name="chart" /> Reportes
            </a>
            @endif
            @if ($esOlivos)
            <a href="{{ route('loteamientos.index') }}" @class(['nav-link', 'active' => request()->routeIs('loteamientos.*')])>
                <x-icon name="map-pin" /> Loteamiento
            </a>
            @endif
            @if ($esJuridico)
            <a href="{{ route('presupuestos.index') }}" @class(['nav-link', 'active' => request()->routeIs('presupuestos.*')])>
                <x-icon name="calculator" /> Presupuestos
            </a>
            <a href="{{ route('cobros.index') }}" @class(['nav-link', 'active' => request()->routeIs('cobros.*')])>
                <x-icon name="dollar" /> Pagos
            </a>
            <a href="{{ route('articulos.index') }}" @class(['nav-link', 'active' => request()->routeIs('articulos.*')])>
                <x-icon name="file-text" /> Artículos
            </a>
            @endif

            @if ($authUser->isAdmin())
                <div class="nav-title">Administración</div>
                <a href="{{ route('users.index') }}" @class(['nav-link', 'active' => request()->routeIs('users.*')])>
                    <x-icon name="users" /> Usuarios
                </a>
                <a href="{{ route('roles.index') }}" @class(['nav-link', 'active' => request()->routeIs('roles.*')])>
                    <x-icon name="shield" /> Roles
                </a>
                @if ($esReserva)
                <a href="{{ route('mora.edit') }}" @class(['nav-link', 'active' => request()->routeIs('mora.*')])>
                    <x-icon name="sliders" /> Parámetros de mora
                </a>
                @endif
            @endif

            @if ($authUser->isDeveloper())
                <div class="nav-title">Sistema</div>
                <a href="{{ route('sistema.index') }}" @class(['nav-link', 'active' => request()->routeIs('sistema.*')])>
                    <x-icon name="sliders" /> Configuraciones
                </a>
            @endif
        </nav>

        <div class="sidebar-foot">
            <div class="user-card">
                <x-avatar :user="$authUser" />
                <div class="info">
                    <div class="name">{{ $authUser->name }}</div>
                    <div class="email">{{ $authUser->role?->name ?? 'Sin rol' }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-icon" title="Cerrar sesión" aria-label="Cerrar sesión">
                        <x-icon name="log-out" />
                    </button>
                </form>
            </div>
        </div>
    </aside>
    <div class="backdrop" id="backdrop"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="btn-icon menu-toggle" id="menu-toggle" aria-label="Abrir menú">
                <x-icon name="menu" />
            </button>
            <nav class="breadcrumb">
                <a href="{{ route('dashboard') }}" class="hide-sm">{{ $empresaActual['nombre'] }}</a>
                <x-icon name="chevron-right" :size="14" class="hide-sm" />
                @hasSection('breadcrumb')
                    @yield('breadcrumb')
                @else
                    <span class="current">@yield('title', 'Inicio')</span>
                @endif
            </nav>
            <div class="topbar-actions">
                <x-role-badge :role="$authUser->role" />
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success" data-dismissible>
                    <x-icon name="check-circle" />
                    <div>{{ session('success') }}</div>
                    <button type="button" class="close" aria-label="Cerrar"><x-icon name="x" :size="16" /></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-error">
                    <x-icon name="alert-circle" />
                    <div>{{ session('error') }}</div>
                    <button type="button" class="close" aria-label="Cerrar"><x-icon name="x" :size="16" /></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">
                    <x-icon name="alert-circle" />
                    <div>
                        @if ($errors->count() === 1)
                            {{ $errors->first() }}
                        @else
                            <strong>Revisa los siguientes campos:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}" defer></script>
@include('partials.modal-confirmar')
@if ($authUser->isAdmin())
    @include('partials.modal-anular')
@endif
@stack('scripts')
</body>
</html>
