@extends('layouts.panel')

@section('title', 'Migraciones')

@section('breadcrumb')
    <a href="{{ route('sistema.index') }}">Configuraciones</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">Migraciones</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Migraciones</h1>
            <p>Aplica los cambios de estructura de la base de datos sin usar la terminal ni mover la base.</p>
        </div>
        <div class="actions">
            <form method="POST" action="{{ route('sistema.migraciones.sql') }}">
                @csrf
                <button type="submit" class="btn"><x-icon name="eye" :size="16" /> Ver SQL</button>
            </form>
            <form method="POST" action="{{ route('sistema.migraciones.migrar') }}"
                  @if ($pendientes > 0) data-confirm="¿Aplicar {{ $pendientes }} {{ $pendientes === 1 ? 'migración pendiente' : 'migraciones pendientes' }} a la base de datos? Conviene tener un respaldo (phpMyAdmin → Exportar) antes." @endif>
                @csrf
                <button type="submit" class="btn btn-primary"><x-icon name="database" :size="16" /> Ejecutar pendientes</button>
            </form>
        </div>
    </div>

    <div class="grid grid-stats">
        <div class="card stat-card">
            <span @class(['icon-chip', 'amber' => $pendientes > 0, 'green' => $pendientes === 0])><x-icon :name="$pendientes > 0 ? 'clock' : 'check-circle'" /></span>
            <div>
                <div class="stat-value">{{ $pendientes }}</div>
                <div class="stat-label">{{ $pendientes === 0 ? 'Base de datos al día' : ($pendientes === 1 ? 'Migración pendiente' : 'Migraciones pendientes') }}</div>
            </div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip"><x-icon name="database" /></span>
            <div>
                <div class="stat-value">{{ $aplicadas }}</div>
                <div class="stat-label">Aplicadas</div>
            </div>
        </div>
    </div>

    @if ($resumen = session('resumen'))
        @if ($resumen['ok'])
            <div class="card migracion-resumen ok">
                <span class="icon-chip green"><x-icon name="check-circle" /></span>
                <div>
                    <h2>Todo listo: no falta nada</h2>
                    <p>
                        @if ($resumen['aplicadas'] > 0)
                            Se {{ $resumen['aplicadas'] === 1 ? 'aplicó 1 migración' : 'aplicaron '.$resumen['aplicadas'].' migraciones' }} correctamente.
                        @else
                            No había migraciones pendientes.
                        @endif
                        La base de datos está al día con el código.
                    </p>
                </div>
            </div>
        @else
            <div class="card migracion-resumen error">
                <span class="icon-chip rose"><x-icon name="alert-circle" /></span>
                <div>
                    <h2>Faltan migraciones por aplicar</h2>
                    <p>
                        @if ($resumen['aplicadas'] > 0)
                            Se {{ $resumen['aplicadas'] === 1 ? 'aplicó 1' : 'aplicaron '.$resumen['aplicadas'] }} antes del error.
                        @endif
                        {{ $resumen['restantes'] === 1 ? 'Queda 1 migración pendiente' : 'Quedan '.$resumen['restantes'].' migraciones pendientes' }}.
                        Revisá el detalle abajo, corregí el problema y volvé a ejecutar.
                    </p>
                </div>
            </div>
        @endif
    @endif

    @if (session('salida'))
        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm"><x-icon name="file-text" :size="16" /></span>
                <div><h2>Resultado</h2><p>Salida del comando <code>migrate</code></p></div>
            </div>
            <pre class="salida-comando">{{ session('salida') }}</pre>
        </div>
    @endif

    <div class="card">
        <div class="card-head">
            <span class="icon-chip sm"><x-icon name="layers" :size="16" /></span>
            <div><h2>Migraciones del sistema</h2><p>Las pendientes aparecen primero.</p></div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Migración</th><th>Estado</th><th class="num">Lote</th></tr></thead>
                <tbody>
                @foreach ($migraciones as $m)
                    <tr>
                        <td><code>{{ $m->nombre }}</code></td>
                        <td>
                            @if ($m->aplicada)
                                <span class="badge badge-green"><span class="dot"></span> Aplicada</span>
                            @else
                                <span class="badge badge-amber"><span class="dot"></span> Pendiente</span>
                            @endif
                        </td>
                        <td class="num text-2">{{ $m->lote ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$migraciones" />
    </div>
@endsection
