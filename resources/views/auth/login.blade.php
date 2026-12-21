<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Ingresar · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
@php
    $siteName = config('app.name');
    // Otros sistemas del grupo (se abren en otra pestaña).
    $otrosSistemas = \App\Support\Empresa::OTROS_SISTEMAS;
@endphp
<div class="auth">
    <aside class="auth-aside">
        <div class="brand">
            <div class="brand-logo">{{ mb_strtoupper(mb_substr($siteName, 0, 1)) }}</div>
            {{ $siteName }}
        </div>

        <div>
            <h2>Todas tus empresas, un solo acceso.</h2>
            <p>Clientes, ventas, cobranzas y reportes de cada empresa del grupo, en un mismo panel.</p>
            <div class="auth-empresas">
                @foreach (\App\Support\Empresa::LISTA as $e)
                    <div class="auth-empresa" style="--c: {{ $e['color'] }}">
                        <span class="emp-ico"><x-icon :name="$e['icon']" :size="18" /></span>
                        <span><strong>{{ $e['nombre'] }}</strong><small>{{ $e['descripcion'] }}</small></span>
                    </div>
                @endforeach
                @foreach ($otrosSistemas as $o)
                    <a href="{{ $o['url'] }}" target="_blank" rel="noopener" class="auth-empresa auth-externo" style="--c: {{ $o['color'] }}" title="Abrir {{ $o['nombre'] }} en otra pestaña">
                        <span class="emp-ico"><x-icon :name="$o['icon']" :size="18" /></span>
                        <span><strong>{{ $o['nombre'] }}</strong><small>{{ $o['descripcion'] }}</small></span>
                        <x-icon name="external-link" :size="14" class="icon auth-externo-ico" />
                    </a>
                @endforeach
            </div>
            <p class="auth-nota"><x-icon name="lock" :size="15" /> Cada usuario ve solo las empresas que tiene asignadas.</p>
        </div>

        <div class="foot">© {{ date('Y') }} {{ $siteName }}</div>
    </aside>

    <main class="auth-main">
        <div class="auth-form">
            <div class="auth-mobile-brand">
                <div class="brand-logo">{{ mb_strtoupper(mb_substr($siteName, 0, 1)) }}</div>
                {{ $siteName }}
            </div>
            <div class="auth-mobile-empresas">
                @foreach (\App\Support\Empresa::LISTA as $e)
                    <span class="emp-ico" style="--c: {{ $e['color'] }}" title="{{ $e['nombre'] }}"><x-icon :name="$e['icon']" :size="15" /></span>
                @endforeach
            </div>

            <h1>Bienvenido</h1>
            <p class="lead">Ingresá con tu usuario. Después elegís con qué empresa trabajar.</p>

            @if ($errors->any())
                <div class="alert alert-error">
                    <x-icon name="alert-circle" />
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <div class="input-icon">
                        <x-icon name="mail" />
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="tu@email.com">
                    </div>
                </div>
                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="input-icon input-password">
                        <x-icon name="lock" />
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                        <button type="button" class="ver-password" aria-label="Mostrar contraseña" title="Mostrar contraseña" data-ver-password>
                            <x-icon name="eye" :size="16" class="icon ojo" /><x-icon name="eye-off" :size="16" class="icon ojo-tachado" />
                        </button>
                    </div>
                </div>
                <div class="row-between">
                    <label class="checkbox"><input type="checkbox" name="remember" value="1"> Mantener sesión iniciada</label>
                </div>
                <button type="submit" class="btn btn-primary btn-block">
                    Ingresar <x-icon name="chevron-right" :size="16" />
                </button>
            </form>

            {{-- En el celular el panel lateral no se ve: los otros sistemas van acá abajo. --}}
            <div class="auth-mobile-otros">
                <small>Otros sistemas</small>
                @foreach ($otrosSistemas as $o)
                    <a href="{{ $o['url'] }}" target="_blank" rel="noopener" style="--c: {{ $o['color'] }}">
                        <span class="emp-ico"><x-icon :name="$o['icon']" :size="15" /></span>
                        <span>{{ $o['nombre'] }}</span>
                        <x-icon name="external-link" :size="14" />
                    </a>
                @endforeach
            </div>
        </div>
    </main>
</div>
<script>
    // Mostrar / ocultar la contraseña.
    document.querySelector('[data-ver-password]')?.addEventListener('click', function () {
        const input = document.getElementById('password');
        const mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';
        this.classList.toggle('visible', mostrar);
        this.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
        this.title = this.getAttribute('aria-label');
        input.focus();
    });
</script>
</body>
</html>
