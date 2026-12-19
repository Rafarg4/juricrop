@extends('layouts.panel')

@section('title', 'Configuraciones')

@section('content')
    <div class="page-header">
        <div>
            <h1>Configuraciones</h1>
            <p>Herramientas del sistema, disponibles solo para el desarrollador.</p>
        </div>
    </div>

    {{-- Cada módulo nuevo de configuración se agrega como otra tarjeta. --}}
    <div class="grid grid-sections">
        <a href="{{ route('sistema.migraciones') }}" class="card section-card">
            <div class="top">
                <span @class(['icon-chip', 'amber' => $pendientes > 0])><x-icon name="database" /></span>
                <h3>Migraciones</h3>
                <x-icon name="arrow-right" class="go" />
            </div>
            <p class="text-2" style="margin:0">Aplicá los cambios de estructura de la base de datos desde el panel, sin terminal ni mover la base.</p>
            <div class="meta">
                @if ($pendientes > 0)
                    <x-icon name="clock" :size="14" /> {{ $pendientes }} {{ $pendientes === 1 ? 'migración pendiente' : 'migraciones pendientes' }}
                @else
                    <x-icon name="check-circle" :size="14" /> Base de datos al día
                @endif
            </div>
        </a>
    </div>
@endsection
