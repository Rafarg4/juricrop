@extends('layouts.panel')

@section('title', 'Reportes')

@section('content')
    <div class="page-header">
        <div>
            <h1>Reportes</h1>
            <p>Consultas de cobranza y estados de cuenta de clientes.</p>
        </div>
    </div>

    <div class="grid grid-sections">
        <a href="{{ route('reportes.morosos') }}" class="card section-card">
            <div class="top">
                <span class="icon-chip rose"><x-icon name="alert-circle" /></span>
                <h3>Clientes morosos</h3>
                <x-icon name="arrow-right" class="go" />
            </div>
            <p class="text-2" style="margin:0">Clientes con cuotas vencidas, días de atraso, monto adeudado y antigüedad de la deuda.</p>
            <div class="meta"><x-icon name="users" :size="14" /> {{ $morosos }} {{ $morosos === 1 ? 'cliente con atraso' : 'clientes con atraso' }}</div>
        </a>
        <a href="{{ route('reportes.clientes') }}" class="card section-card">
            <div class="top">
                <span class="icon-chip"><x-icon name="file-text" /></span>
                <h3>Estado de cuenta por cliente</h3>
                <x-icon name="arrow-right" class="go" />
            </div>
            <p class="text-2" style="margin:0">Todas las ventas y todos los pagos de un cliente, con extracto imprimible y exportación a Excel.</p>
            <div class="meta"><x-icon name="contact" :size="14" /> {{ $clientes }} {{ $clientes === 1 ? 'cliente' : 'clientes' }}</div>
        </a>
        <a href="{{ route('pagos.index') }}" class="card section-card">
            <div class="top">
                <span class="icon-chip green"><x-icon name="dollar" /></span>
                <h3>Cobros por período</h3>
                <x-icon name="arrow-right" class="go" />
            </div>
            <p class="text-2" style="margin:0">Pagos recibidos entre fechas, por medio de pago y moneda, con totales y exportación.</p>
            <div class="meta"><x-icon name="calendar" :size="14" /> Este mes, mes anterior, año…</div>
        </a>
    </div>
@endsection
