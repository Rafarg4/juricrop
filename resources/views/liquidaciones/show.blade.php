@extends('layouts.panel')

@php
    $v = $l->venta;
    $c = $v->cliente;
    $puedeEditar = auth()->user()->puedeEditar();
@endphp

@section('title', 'Liquidación N° '.$l->numero())

@section('breadcrumb')
    <a href="{{ route('liquidaciones.index') }}">Liquidación</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">N° {{ $l->numero() }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Liquidación N° {{ $l->numero() }} <span class="badge badge-gray">{{ $l->tipoNombre() }}</span></h1>
            <p>{{ $c->apellido }}, {{ $c->nombre }} · Lote {{ $v->lote }} · Mz {{ $v->manzana }} · al {{ $l->fecha->format('d/m/Y') }}</p>
        </div>
        <div class="actions">
            <a href="{{ route('liquidaciones.index') }}" class="btn"><x-icon name="arrow-left" :size="16" /> Volver</a>
            <a href="{{ route('liquidaciones.imprimir', $l) }}" class="btn btn-primary" target="_blank"><x-icon name="printer" :size="16" /> Imprimir / PDF</a>
            <a href="{{ route('ventas.create', ['refinancia' => $l->id]) }}" class="btn" data-cargando><x-icon name="calculator" :size="16" /> Refinanciar</a>
            @if ($puedeEditar)
                <form method="POST" action="{{ route('liquidaciones.destroy', $l) }}" data-cargando="Anulando la liquidación…" data-confirm-titulo="Anular liquidación N° {{ $l->numero() }}" data-confirm-boton="Anular liquidación" data-confirm="Se borra el cálculo y la venta vuelve a estar activa: se podrán registrar pagos de nuevo.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-soft"><x-icon name="trash" :size="16" /> Anular</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-stats stats-money" style="margin-bottom:14px">
        <div class="card stat-card">
            <span class="icon-chip"><x-icon name="dollar" /></span>
            <div><div class="stat-value">{{ $l->dinero($l->capital_pendiente) }}</div><div class="stat-label">Capital pendiente</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip amber"><x-icon name="percent" /></span>
            <div><div class="stat-value">{{ $l->dinero($l->totalIntereses()) }}</div><div class="stat-label">Intereses (moratorio + punitorio)</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip green"><x-icon name="check-circle" /></span>
            <div><div class="stat-value">{{ $l->dinero($l->pagos_total) }}</div><div class="stat-label">Pagos recibidos</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip sky"><x-icon name="scale" /></span>
            <div><div class="stat-value">{{ $l->dinero($l->saldo_total) }}</div><div class="stat-label">Saldo total al {{ $l->fecha->format('d/m/Y') }}</div></div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-head">
                <span class="icon-chip sm amber"><x-icon name="calculator" :size="16" /></span>
                <div><h2>Obligación total por decaimiento de plazos</h2><p>{{ $l->dias }} días de interés · emitida{{ $l->user ? ' por '.$l->user->name : '' }} el {{ $l->created_at->format('d/m/Y') }}</p></div>
            </div>
            <div class="card-body liq-pantalla">
                @include('liquidaciones._tablas')
                @if ($l->observaciones)
                    <div class="label" style="margin-top:14px">Observaciones</div>
                    <p class="lote-descripcion" style="margin:0">{{ $l->observaciones }}</p>
                @endif
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:14px">
            <div class="card">
                <div class="card-head">
                    <span class="icon-chip sm"><x-icon name="user" :size="16" /></span>
                    <div><h2>Cliente</h2></div>
                </div>
                <div class="card-body">
                    <ul class="summary">
                        <li><span>Nombre</span><strong>{{ $c->nombre_completo }}</strong></li>
                        <li><span>Documento</span><strong>{{ $c->documento }}</strong></li>
                        @if ($c->telefono)<li><span>Teléfono</span><strong>{{ $c->telefono }}</strong></li>@endif
                        @if ($c->direccion)<li><span>Dirección</span><strong>{{ $c->direccion }}</strong></li>@endif
                    </ul>
                </div>
            </div>
            <div class="card">
                <div class="card-head">
                    <span class="icon-chip sm amber"><x-icon name="map" :size="16" /></span>
                    <div><h2>Venta</h2></div>
                    <div class="right"><a href="{{ route('ventas.show', $v) }}" class="btn btn-sm">Ver ficha</a></div>
                </div>
                <div class="card-body">
                    <ul class="summary">
                        <li><span>Lote / Manzana</span><strong>Lote {{ $v->lote }} · Mz {{ $v->manzana }}</strong></li>
                        <li><span>Precio</span><strong>{{ $v->dinero($v->precio_total) }}</strong></li>
                        <li><span>Estado</span><strong>@include('ventas._situacion', ['situacion' => $v->situacion()])</strong></li>
                    </ul>
                </div>
            </div>
            <div class="card">
                <div class="card-head">
                    <span class="icon-chip sm green"><x-icon name="calculator" :size="16" /></span>
                    <div><h2>Refinanciar</h2><p>Crea una venta nueva del mismo lote con el saldo total como precio.</p></div>
                </div>
                <div class="card-body">
                    <a href="{{ route('ventas.create', ['refinancia' => $l->id]) }}" class="btn btn-primary" data-cargando><x-icon name="plus" :size="16" /> Nueva venta por {{ $l->dinero($l->saldo_total) }}</a>
                </div>
            </div>
        </div>
    </div>
@endsection
