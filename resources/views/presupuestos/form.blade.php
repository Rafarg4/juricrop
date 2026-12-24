@extends('layouts.panel')

@php
    use App\Models\Presupuesto;
    use App\Support\Moneda;
    $editing = $presupuesto->exists;
    $filas = old('items', $items);
    $f = fn ($campo) => old($campo, $presupuesto->{$campo});
@endphp

@section('title', $editing ? 'Editar presupuesto' : 'Nuevo presupuesto')

@section('breadcrumb')
    <a href="{{ route('presupuestos.index') }}">Presupuestos</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? 'N° '.$presupuesto->numero() : 'Nuevo' }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar presupuesto N° '.$presupuesto->numero() : 'Nuevo presupuesto' }}</h1>
            <p>Elegí el cliente, cargá los ítems y después imprimilo o guardalo en PDF.</p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('presupuestos.update', $presupuesto) : route('presupuestos.store') }}" class="card" id="presupuesto-form">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="user" :size="16" /></span> Datos</h3>
            <div class="form-row">
                <div class="field">
                    <label for="cliente_id">Cliente</label>
                    <select id="cliente_id" name="cliente_id" data-buscable="Escribí el nombre, apellido o documento…" required @class(['is-invalid' => $errors->has('cliente_id')])>
                        <option value="">— Elegí un cliente —</option>
                        @foreach ($clientes as $c)
                            <option value="{{ $c->id }}" @selected((int) $f('cliente_id') === $c->id)>{{ $c->apellido }}, {{ $c->nombre }} · {{ $c->documento }}</option>
                        @endforeach
                    </select>
                    @error('cliente_id')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else
                        <div class="help">¿No está en la lista? Cargalo primero en <a href="{{ route('clientes.create') }}">Clientes</a>.</div>
                    @enderror
                </div>
                <div class="field">
                    <label for="asunto">Asunto</label>
                    <input type="text" id="asunto" name="asunto" value="{{ $f('asunto') }}" required maxlength="255" placeholder="Ej.: Sucesión, divorcio, escritura…" @class(['is-invalid' => $errors->has('asunto')])>
                    @error('asunto')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-row-3">
                <div class="field">
                    <label for="fecha">Fecha</label>
                    <input type="date" id="fecha" name="fecha" value="{{ old('fecha', $presupuesto->fecha?->toDateString()) }}" required @class(['is-invalid' => $errors->has('fecha')])>
                    @error('fecha')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="validez_dias">Validez</label>
                    <div class="input-suffix">
                        <input type="number" id="validez_dias" name="validez_dias" value="{{ $f('validez_dias') }}" required min="1" max="365" step="1" @class(['is-invalid' => $errors->has('validez_dias')])>
                        <span>días</span>
                    </div>
                    @error('validez_dias')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="moneda">Moneda</label>
                    <select id="moneda" name="moneda" required>
                        @foreach (Moneda::LISTA as $codigo => $m)
                            <option value="{{ $codigo }}" data-dec="{{ $m['decimales'] }}" data-sym="{{ $m['simbolo'] }}" @selected($f('moneda') === $codigo)>{{ $m['nombre'] }} ({{ $m['simbolo'] }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm amber"><x-icon name="list" :size="16" /></span> Ítems</h3>
            @error('items')<div class="field"><div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div></div>@enderror
            <div class="table-wrap">
                <table class="table-sm" id="items-tabla">
                    <thead>
                    <tr><th>Descripción</th><th style="width:110px">Cantidad</th><th style="width:170px">Precio unitario</th><th class="num" style="width:150px">Subtotal</th><th style="width:40px"></th></tr>
                    </thead>
                    <tbody id="items-body">
                    @foreach ($filas as $i => $item)
                        <tr data-item>
                            <td><input type="text" name="items[{{ $i }}][descripcion]" value="{{ $item['descripcion'] ?? '' }}" required maxlength="255" placeholder="Ej.: Honorarios profesionales" @class(['is-invalid' => $errors->has("items.$i.descripcion")])></td>
                            <td><input type="number" name="items[{{ $i }}][cantidad]" value="{{ $item['cantidad'] ?? 1 }}" required min="0.01" step="0.01" data-cantidad @class(['is-invalid' => $errors->has("items.$i.cantidad")])></td>
                            <td><input type="number" name="items[{{ $i }}][precio]" value="{{ $item['precio'] ?? '' }}" required min="0" step="any" data-precio @class(['is-invalid' => $errors->has("items.$i.precio")])></td>
                            <td class="num" data-subtotal>—</td>
                            <td><button type="button" class="btn-icon danger" data-quitar title="Quitar ítem" aria-label="Quitar ítem"><x-icon name="trash" :size="15" /></button></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="3"><button type="button" class="btn btn-sm" id="agregar-item"><x-icon name="plus" :size="14" /> Agregar ítem</button></td>
                        <td class="num"><strong id="total">—</strong></td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="form-section">
            <h3 class="form-section-title"><span class="icon-chip sm green"><x-icon name="file-text" :size="16" /></span> Condiciones</h3>
            <div class="form-row">
                <div class="field">
                    <label for="observaciones">Observaciones <span class="optional">(opcional, salen en el PDF)</span></label>
                    <textarea id="observaciones" name="observaciones" rows="4" maxlength="5000" placeholder="Ej.: forma de pago, qué incluye, gastos no incluidos…">{{ $f('observaciones') }}</textarea>
                </div>
                <div class="field">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado" required>
                        @foreach (Presupuesto::ESTADOS as $clave => $e)
                            <option value="{{ $clave }}" @selected($f('estado') === $clave)>{{ $e['nombre'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card-foot">
            <a href="{{ $editing ? route('presupuestos.show', $presupuesto) : route('presupuestos.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" :size="16" /> {{ $editing ? 'Guardar cambios' : 'Crear presupuesto' }}</button>
        </div>
    </form>

    <template id="item-template">
        <tr data-item>
            <td><input type="text" data-name="descripcion" required maxlength="255" placeholder="Ej.: Gastos de inscripción"></td>
            <td><input type="number" data-name="cantidad" value="1" required min="0.01" step="0.01" data-cantidad></td>
            <td><input type="number" data-name="precio" required min="0" step="any" data-precio></td>
            <td class="num" data-subtotal>—</td>
            <td><button type="button" class="btn-icon danger" data-quitar title="Quitar ítem" aria-label="Quitar ítem"><x-icon name="trash" :size="15" /></button></td>
        </tr>
    </template>
@endsection

@push('scripts')
    <script>
        (function () {
            var body = document.getElementById('items-body');
            var moneda = document.getElementById('moneda');
            var siguiente = body.querySelectorAll('[data-item]').length;

            function fmt(x) {
                var op = moneda.selectedOptions[0];
                var dec = parseInt(op.dataset.dec, 10) || 0;
                return op.dataset.sym + ' ' + new Intl.NumberFormat('de-DE', { minimumFractionDigits: dec, maximumFractionDigits: dec }).format(x);
            }

            function calcular() {
                var total = 0;
                body.querySelectorAll('[data-item]').forEach(function (tr) {
                    var sub = (parseFloat(tr.querySelector('[data-cantidad]').value) || 0) * (parseFloat(tr.querySelector('[data-precio]').value) || 0);
                    total += sub;
                    tr.querySelector('[data-subtotal]').textContent = fmt(sub);
                });
                document.getElementById('total').textContent = 'Total ' + fmt(total);
                // Siempre queda al menos un ítem.
                body.querySelectorAll('[data-quitar]').forEach(function (b) { b.disabled = body.children.length <= 1; });
            }

            document.getElementById('agregar-item').addEventListener('click', function () {
                var fila = document.getElementById('item-template').content.firstElementChild.cloneNode(true);
                fila.querySelectorAll('[data-name]').forEach(function (input) {
                    input.name = 'items[' + siguiente + '][' + input.dataset.name + ']';
                });
                siguiente++;
                body.appendChild(fila);
                fila.querySelector('input').focus();
                calcular();
            });

            body.addEventListener('click', function (e) {
                var b = e.target.closest('[data-quitar]');
                if (b && body.children.length > 1) { b.closest('tr').remove(); calcular(); }
            });
            body.addEventListener('input', calcular);
            moneda.addEventListener('change', calcular);
            calcular();
        })();
    </script>
@endpush
