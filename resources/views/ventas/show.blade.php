@extends('layouts.panel')

@php
    $saldo = max($venta->totalEnCuotas() - $pagado, 0);
    $porcentaje = $cuotas->count() ? round($pagadas / $cuotas->count() * 100) : 0;
    // Avance en dinero: entrega + cuotas pagadas sobre el total a pagar (entrega + cuotas con interés).
    $totalAPagar = (float) $venta->entrega_inicial + $venta->totalEnCuotas();
    $pctCobrado = $totalAPagar > 0 ? min(100, (int) floor(((float) $venta->entrega_inicial + $pagado) / $totalAPagar * 100)) : 0;
@endphp

@section('title', 'Ficha de venta')

@section('breadcrumb')
    <a href="{{ route('ventas.index') }}">Ventas de lotes</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">Lote {{ $venta->lote }} · Mz {{ $venta->manzana }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Lote {{ $venta->lote }} · Manzana {{ $venta->manzana }}</h1>
            <p>{{ $venta->cliente->apellido }}, {{ $venta->cliente->nombre }} — Doc. {{ $venta->cliente->documento }} · <a href="{{ route('reportes.cliente', $venta->cliente) }}">Estado de cuenta del cliente</a></p>
        </div>
        <div class="actions no-print">
            <a href="{{ route('ventas.extracto', $venta) }}" target="_blank" class="btn"><x-icon name="printer" :size="16" /> Extracto</a>
            @if (auth()->user()->puedeEditar())
                <a href="{{ route('ventas.edit', $venta) }}" class="btn"><x-icon name="pencil" :size="16" /> Editar</a>
            @endif
            @if ($proxima && $venta->estado === 'activa')
                <a href="{{ route('liquidaciones.create', ['venta' => $venta->id]) }}" class="btn" data-cargando="Cargando la liquidación…"><x-icon name="scale" :size="16" /> Liquidar</a>
                <a href="{{ route('pagos.create', $venta) }}" class="btn btn-primary"><x-icon name="dollar" :size="16" /> Registrar pago</a>
            @endif
            @if ($pagos->isEmpty() && auth()->user()->puedeEditar())
                <form method="POST" action="{{ route('ventas.destroy', $venta) }}" data-confirm="¿Eliminar esta venta y todas sus cuotas?">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger-soft"><x-icon name="trash" :size="16" /> Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    @if ($venta->estado === 'liquidada' && ($liq = $venta->liquidaciones()->first()))
        <div class="alert alert-warning no-print">
            <x-icon name="scale" />
            <div>Venta <strong>liquidada</strong> (de baja) el {{ $liq->fecha->format('d/m/Y') }}: saldo total {{ $liq->dinero($liq->saldo_total) }}. Ya no se registran pagos en esta venta.</div>
            <a href="{{ route('liquidaciones.show', $liq) }}" class="recibo-link">Ver liquidación N° {{ $liq->numero() }} →</a>
        </div>
    @endif

    @if (session('recibo'))
        <div class="alert alert-success no-print">
            <x-icon name="printer" />
            <div>¿Quieres imprimir el recibo del pago?</div>
            <a href="{{ route('pagos.recibo', session('recibo')) }}" class="recibo-link">Ver recibo N° {{ str_pad(session('recibo'), 6, '0', STR_PAD_LEFT) }} →</a>
        </div>
    @endif

    <div class="grid grid-stats stats-money">
        <div class="card stat-card">
            <span class="icon-chip"><x-icon name="dollar" /></span>
            <div><div class="stat-value">{{ $venta->dinero($venta->precio_total) }}</div><div class="stat-label">Precio total</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip green"><x-icon name="check-circle" /></span>
            <div><div class="stat-value">{{ $venta->dinero((float) $venta->entrega_inicial + $pagado) }}</div><div class="stat-label">Cobrado (entrega + cuotas)</div></div>
        </div>
        <div class="card stat-card">
            <span class="icon-chip amber"><x-icon name="clock" /></span>
            <div><div class="stat-value">{{ $venta->dinero($saldo) }}</div><div class="stat-label">Saldo pendiente</div>@if ($moraTotal > 0)<div class="mora-note">+ mora {{ $venta->dinero($moraTotal) }}@if ($punitorioTotal > 0) (incl. punitorio {{ $venta->dinero($punitorioTotal) }})@endif</div>@endif</div>
        </div>
        <div class="card stat-card stat-avance">
            <span @class(['icon-chip', 'green' => $saldo <= 0])><x-icon name="check-circle" /></span>
            <div>
                <div class="stat-value">{{ $pctCobrado }}% <span class="stat-avance-falta">pagado</span></div>
                <div class="progress progress-lg"><div style="width: {{ $pctCobrado }}%"></div></div>
                <div class="stat-label">
                    @if ($vencidas->isNotEmpty())
                        <span style="color:var(--danger);font-weight:600">{{ $vencidas->count() }} {{ $vencidas->count() === 1 ? 'cuota vencida' : 'cuotas vencidas' }}</span> ·
                    @endif
                    {{ $saldo > 0 ? 'falta '.(100 - $pctCobrado).'%' : 'pagado completo' }} · {{ $pagadas }} de {{ $cuotas->count() }} cuotas
                </div>
            </div>
        </div>
    </div>

    @php $pagosActivos = $pagos->whereNull('anulado_at')->count(); @endphp
    <nav class="tabs no-print" data-tabs data-default="{{ session('tab') ?? (session('recibo') ? 'pagos' : ($errors->hasAny(['fecha', 'descripcion']) ? 'seguimiento' : 'cuotas')) }}" role="tablist">
        <button type="button" role="tab" data-tab="cuotas">
            <x-icon name="list" :size="16" /> Plan de cuotas
            <span class="tab-count">{{ $pagadas }}/{{ $cuotas->count() }}</span>
            @if ($vencidas->isNotEmpty())<span class="tab-count rojo">{{ $vencidas->count() }} {{ $vencidas->count() === 1 ? 'vencida' : 'vencidas' }}</span>@endif
        </button>
        <button type="button" role="tab" data-tab="pagos">
            <x-icon name="dollar" :size="16" /> Pagos
            <span class="tab-count">{{ $pagosActivos }}</span>
        </button>
        <button type="button" role="tab" data-tab="seguimiento">
            <x-icon name="message" :size="16" /> Seguimiento
            <span class="tab-count">{{ $seguimientos->count() }}</span>
        </button>
        <button type="button" role="tab" data-tab="datos">
            <x-icon name="file-text" :size="16" /> Datos de la venta
        </button>
    </nav>

    @include('ventas._seguimiento')

    <div class="card tab-panel" data-panel="datos" id="tab-datos">
        <div class="card-head">
            <span class="icon-chip sm"><x-icon name="file-text" :size="16" /></span>
            <div><h2>Datos de la venta</h2><p>Cargada el {{ $venta->created_at->format('d/m/Y') }}{{ $venta->cargadaPor() ? ' por '.$venta->cargadaPor() : '' }}</p></div>
            <div class="right">@include('ventas._situacion', ['situacion' => $venta->situacion()])</div>
        </div>
        <div class="card-body">
            <div class="ficha-head">
                <div><div class="k">Propietario</div><div class="v">{{ $venta->cliente->nombre_completo }}</div></div>
                <div><div class="k">Documento</div><div class="v">{{ $venta->cliente->documento }}</div></div>
                <div><div class="k">Teléfono</div><div class="v">{{ $venta->cliente->telefono ?: '—' }}</div></div>
                <div><div class="k">Lote / Manzana</div><div class="v">{{ $venta->lote }} / {{ $venta->manzana }}</div></div>
                <div><div class="k">Superficie</div><div class="v">{{ $venta->superficie ? rtrim(rtrim(number_format($venta->superficie, 2, ',', '.'), '0'), ',').' m²' : '—' }}</div></div>
                <div><div class="k">Fecha de venta</div><div class="v">{{ $venta->fecha_venta->format('d/m/Y') }}</div></div>
                <div><div class="k">Forma de pago</div><div class="v">Financiado · {{ \App\Support\Moneda::LISTA[$venta->moneda]['nombre'] ?? $venta->moneda }}</div></div>
                <div><div class="k">Entrega inicial</div><div class="v">{{ $venta->dinero($venta->entrega_inicial) }}{{ $venta->fecha_entrega ? ' · '.$venta->fecha_entrega->format('d/m/Y') : '' }}</div></div>
                <div><div class="k">Cuotas</div><div class="v">{{ $venta->cantidad_cuotas }} × {{ $venta->dinero($venta->monto_cuota) }}</div></div>
                <div><div class="k">Tasa de interés</div><div class="v">{{ $venta->textoInteres() }}</div></div>
                @if ($venta->tieneRefuerzos())<div><div class="k">Refuerzos</div><div class="v">{{ $venta->condicionesRefuerzos() }}</div></div>@endif
                <div><div class="k">Monto financiado</div><div class="v">{{ $venta->dinero($venta->monto_financiado) }}</div></div>
                <div><div class="k">Total intereses</div><div class="v">{{ $venta->dinero($venta->total_intereses) }}</div></div>
                <div><div class="k">Mora por atraso</div><div class="v">{{ $venta->condicionesMora() ?? 'No cobra mora' }}</div></div>
            </div>
            @if ($venta->observaciones)
                <div class="alert" style="margin:20px 0 0;border-color:var(--border);background:var(--surface-2);color:var(--text-2)">
                    <x-icon name="file-text" /><div style="white-space:pre-line">{{ $venta->observaciones }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="card tab-panel" data-panel="pagos" id="tab-pagos">
        <div class="card-head">
            <span class="icon-chip sm amber"><x-icon name="dollar" :size="16" /></span>
            <div><h2>Historial de pagos</h2><p>{{ $pagos->whereNull('anulado_at')->count() }} {{ $pagos->whereNull('anulado_at')->count() === 1 ? 'pago registrado' : 'pagos registrados' }}</p></div>
            @if ($proxima)
                <div class="right no-print"><a href="{{ route('pagos.create', $venta) }}" class="btn btn-sm btn-primary"><x-icon name="plus" :size="14" /> Registrar pago</a></div>
            @endif
        </div>
        @if ($pagos->isEmpty())
            <div class="empty" style="padding:36px 24px">
                <p style="margin:0">Todavía no se registraron pagos de cuotas.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table-sm" data-paginar="10">
                    <thead><tr><th>Recibo</th><th>Fecha</th><th class="num">Monto</th><th>Cuotas</th><th class="hide-sm">Medio</th><th class="hide-sm">Comprobante</th><th class="hide-sm">Registró</th><th class="no-print"></th></tr></thead>
                    <tbody>
                    @foreach ($pagos as $p)
                        <tr @class(['row-anulado' => $p->anulado()])>
                            <td><strong>{{ $p->numeroRecibo() }}</strong></td>
                            <td>{{ $p->fecha->format('d/m/Y') }}</td>
                            <td class="num"><strong>{{ $venta->dinero($p->total(), false) }}</strong>@if ((float) $p->mora > 0)<div class="mora-note">incl. mora {{ $venta->dinero($p->mora) }}@if ((float) $p->punitorio > 0) (punitorio {{ $venta->dinero($p->punitorio) }})@endif</div>@endif</td>
                            <td>
                                {{ $p->detalleCuotas() }}
                                @if ($p->anulado())
                                    <div><span class="badge badge-red" title="{{ $p->motivo_anulacion }}">Anulado {{ $p->anulado_at->format('d/m/Y') }}</span></div>
                                @elseif ($p->observacion)
                                    <div class="muted" style="font-size:12px">{{ $p->observacion }}</div>
                                @endif
                            </td>
                            <td class="hide-sm">{{ $p->medioNombre() }}{{ $p->banco ? ' · '.$p->banco : '' }}</td>
                            <td class="hide-sm">{{ $p->comprobante ?: '—' }}</td>
                            <td class="hide-sm text-2">{{ $p->registradoPor() ?? '—' }}</td>
                            <td class="actions no-print">
                                <a href="{{ route('pagos.recibo', $p) }}" class="btn-icon" title="Recibo" aria-label="Recibo"><x-icon name="printer" :size="16" /></a>
                                @if (! $p->anulado() && auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('pagos.anular', $p) }}" data-anular data-recibo="{{ $p->numeroRecibo() }}" data-monto="{{ $venta->dinero($p->total()) }}" data-cliente="{{ $venta->cliente->apellido }}, {{ $venta->cliente->nombre }}">
                                        @csrf
                                        <input type="hidden" name="motivo">
                                        <button type="submit" class="btn-icon danger" title="Anular pago" aria-label="Anular pago"><x-icon name="x" :size="16" /></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card tab-panel" data-panel="cuotas" id="tab-cuotas">
        <div class="card-head">
            <span class="icon-chip sm green"><x-icon name="list" :size="16" /></span>
            <div><h2>Plan de cuotas</h2><p>{{ $pagadas }} de {{ $cuotas->count() }} pagadas ({{ $porcentaje }}%)</p></div>
            <div class="right" style="width:200px;align-items:center"><div class="progress" style="width:100%"><div style="width: {{ $porcentaje }}%"></div></div></div>
        </div>
        <div class="table-wrap">
            <table class="table-sm" data-paginar="10">
                <thead>
                <tr>
                    <th>N°</th><th>Vencimiento</th>
                    @if ($venta->tieneInteres())<th class="num">Capital</th><th class="num">Interés</th>@endif
                    <th class="num">Cuota</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th><th>Fecha pago</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($cuotas as $c)
                    @php $estado = $c->estadoVisible(); @endphp
                    <tr @class(['row-vencida' => $estado === 'vencida', 'row-pagada' => $estado === 'pagada', 'row-refuerzo' => $c->esRefuerzo()]) @if ($proxima && $c->id === $proxima->id) data-actual @endif>
                        <td><strong>{{ $c->etiquetaCorta() }}</strong></td>
                        <td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td>
                        @if ($venta->tieneInteres())
                            <td class="num">{{ $venta->dinero($c->capital, false) }}</td>
                            <td class="num">{{ $venta->dinero($c->interes, false) }}</td>
                        @endif
                        <td class="num"><strong>{{ $venta->dinero($c->monto, false) }}</strong></td>
                        <td class="num">{{ (float) $c->monto_pagado > 0 ? $venta->dinero($c->monto_pagado, false) : '—' }}</td>
                        <td class="num">{{ $venta->dinero($c->saldo(), false) }}</td>
                        <td>
                            @switch($estado)
                                @case('pagada')<span class="badge badge-green"><span class="dot"></span> Pagada</span>@break
                                @case('parcial')<span class="badge badge-amber"><span class="dot"></span> Parcial</span>@break
                                @case('vencida')<span class="badge badge-red"><span class="dot"></span> Vencida</span>@if (isset($moras[$c->id]))<div class="mora-note" style="margin-top:3px">Mora {{ $venta->dinero($moras[$c->id]['mora']) }} · {{ $moras[$c->id]['dias'] }} días</div>{!! $moras[$c->id]['punitorio'] > 0 ? '<div class="mora-note">incl. punitorio '.e($venta->dinero($moras[$c->id]['punitorio'])).'</div>' : '' !!} @endif @break
                                @default<span class="badge badge-gray"><span class="dot"></span> Pendiente</span>
                            @endswitch
                        </td>
                        <td class="text-2">{{ $c->fecha_pago?->format('d/m/Y') ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <td colspan="2"><strong>Totales</strong></td>
                    @if ($venta->tieneInteres())
                        <td class="num"><strong>{{ $venta->dinero($cuotas->sum('capital'), false) }}</strong></td>
                        <td class="num"><strong>{{ $venta->dinero($cuotas->sum('interes'), false) }}</strong></td>
                    @endif
                    <td class="num"><strong>{{ $venta->dinero($cuotas->sum('monto'), false) }}</strong></td>
                    <td class="num"><strong>{{ $venta->dinero($pagado, false) }}</strong></td>
                    <td class="num"><strong>{{ $venta->dinero($saldo, false) }}</strong></td>
                    <td colspan="2"></td>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>

@endsection
