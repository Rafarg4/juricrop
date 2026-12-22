@extends('layouts.panel')

@php
    use App\Models\Pago;
    use App\Support\Moneda;
    $editing = $cobro->exists;
    $f = fn ($campo) => old($campo, $cobro->{$campo});
@endphp

@section('title', $editing ? 'Editar pago' : 'Registrar pago')

@section('breadcrumb')
    <a href="{{ route('cobros.index') }}">Pagos de clientes</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? 'Editar' : 'Registrar' }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar pago' : 'Registrar pago de cliente' }}</h1>
            <p>Honorarios, gastos u otros pagos de un cliente de Jurídico.</p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('cobros.update', $cobro) : route('cobros.store') }}" class="card">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-section">
            <div class="form-row">
                <div class="field">
                    <label for="cliente_id">Cliente</label>
                    <select id="cliente_id" name="cliente_id" required @class(['is-invalid' => $errors->has('cliente_id')])>
                        <option value="">— Elegí un cliente —</option>
                        @foreach ($clientes as $c)
                            <option value="{{ $c->id }}" @selected((int) $f('cliente_id') === $c->id)>{{ $c->apellido }}, {{ $c->nombre }} · {{ $c->documento }}</option>
                        @endforeach
                    </select>
                    @error('cliente_id')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="presupuesto_id">Presupuesto <span class="optional">(opcional)</span></label>
                    <select id="presupuesto_id" name="presupuesto_id" @class(['is-invalid' => $errors->has('presupuesto_id')])>
                        <option value="">— Sin presupuesto —</option>
                        @foreach ($presupuestos as $p)
                            <option value="{{ $p->id }}" data-cliente="{{ $p->cliente_id }}" data-moneda="{{ $p->moneda }}" @selected((int) $f('presupuesto_id') === $p->id)>
                                N° {{ $p->numero() }} · {{ $p->cliente->apellido }} · {{ \Illuminate\Support\Str::limit($p->asunto, 40) }} · {{ $p->dinero($p->total) }}
                            </option>
                        @endforeach
                    </select>
                    @error('presupuesto_id')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Solo se muestran los presupuestos del cliente elegido.</div>@enderror
                </div>
            </div>

            <div class="form-row-3">
                <div class="field">
                    <label for="monto">Monto</label>
                    <input type="number" id="monto" name="monto" value="{{ $f('monto') !== null ? 0 + $f('monto') : '' }}" required min="0" step="any" autofocus @class(['is-invalid' => $errors->has('monto')])>
                    @error('monto')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="moneda">Moneda</label>
                    <select id="moneda" name="moneda" required>
                        @foreach (Moneda::LISTA as $codigo => $m)
                            <option value="{{ $codigo }}" @selected($f('moneda') === $codigo)>{{ $m['nombre'] }} ({{ $m['simbolo'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="fecha">Fecha</label>
                    <input type="date" id="fecha" name="fecha" value="{{ old('fecha', $cobro->fecha?->toDateString()) }}" max="{{ today()->toDateString() }}" required @class(['is-invalid' => $errors->has('fecha')])>
                    @error('fecha')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-row-3">
                <div class="field">
                    <label for="medio">Medio de pago</label>
                    <select id="medio" name="medio" required>
                        @foreach (Pago::MEDIOS as $k => $label)
                            <option value="{{ $k }}" @selected($f('medio') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="comprobante">N° comprobante <span class="optional">(opcional)</span></label>
                    <input type="text" id="comprobante" name="comprobante" value="{{ $f('comprobante') }}" maxlength="60" placeholder="Depósito, transferencia, recibo…">
                </div>
                <div class="field">
                    <label for="concepto">Concepto</label>
                    <input type="text" id="concepto" name="concepto" value="{{ $f('concepto') }}" required maxlength="255" placeholder="Ej.: Honorarios, adelanto, gastos…" @class(['is-invalid' => $errors->has('concepto')])>
                    @error('concepto')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>

            <div class="field">
                <label for="observacion">Observación <span class="optional">(opcional)</span></label>
                <input type="text" id="observacion" name="observacion" value="{{ $f('observacion') }}" maxlength="255">
            </div>
        </div>

        <div class="card-foot">
            <a href="{{ route('cobros.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" :size="16" /> {{ $editing ? 'Guardar cambios' : 'Registrar pago' }}</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // El selector de presupuesto muestra solo los del cliente elegido y copia su moneda.
        (function () {
            var cliente = document.getElementById('cliente_id');
            var presupuesto = document.getElementById('presupuesto_id');
            var moneda = document.getElementById('moneda');

            function filtrar() {
                Array.from(presupuesto.options).forEach(function (op) {
                    if (!op.value) return;
                    var visible = op.dataset.cliente === cliente.value;
                    op.hidden = !visible;
                    op.disabled = !visible;
                    if (!visible && op.selected) presupuesto.value = '';
                });
            }

            cliente.addEventListener('change', filtrar);
            presupuesto.addEventListener('change', function () {
                var op = presupuesto.selectedOptions[0];
                if (op && op.dataset.moneda) moneda.value = op.dataset.moneda;
            });
            filtrar();
        })();
    </script>
@endpush
