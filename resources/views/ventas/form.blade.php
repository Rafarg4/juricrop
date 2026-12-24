@extends('layouts.panel')

@php
    $editing = $venta->exists;
    $err = fn ($f) => $errors->has($f);
    $val = fn ($f, $default = null) => old($f, $venta->{$f} instanceof \Carbon\CarbonInterface ? $venta->{$f}->toDateString() : ($venta->{$f} ?? $default));
    // "150000000.00" → "150000000", "12.500" → "12.5"
    $num = fn ($f, $default = null) => is_numeric($v = $val($f, $default)) ? (string) (0 + $v) : $v;
@endphp

@section('title', $editing ? 'Editar venta' : 'Nueva venta')

@section('breadcrumb')
    <a href="{{ route('ventas.index') }}">Ventas de lotes</a>
    <x-icon name="chevron-right" :size="14" />
    <span class="current">{{ $editing ? "Lote {$venta->lote} · Mz {$venta->manzana}" : 'Nueva venta' }}</span>
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $editing ? 'Editar venta' : 'Nueva venta de lote' }}</h1>
            <p>{{ $editing ? 'Si cambias las condiciones, las cuotas se vuelven a generar.' : 'Carga los datos y revisa la vista previa antes de generar las cuotas.' }}</p>
        </div>
    </div>

    @if ($bloqueada)
        <div class="alert alert-error">
            <x-icon name="lock" />
            <div>Esta venta ya tiene pagos registrados: solo puedes modificar los datos del lote, la mora y las observaciones.</div>
        </div>
    @endif

    <form method="POST" id="venta-form" action="{{ $editing ? route('ventas.update', $venta) : route('ventas.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="venta-layout">
            <div>
                <div class="card">
                    <div class="form-section">
                        <h3 class="form-section-title"><span class="icon-chip sm sky"><x-icon name="contact" :size="16" /></span> Cliente</h3>
                        <div class="field">
                            <label for="cliente_id">Cliente</label>
                            <select id="cliente_id" name="cliente_id" data-buscable="Escribí el nombre, apellido o documento…" required @disabled($bloqueada) @class(['is-invalid' => $err('cliente_id')])>
                                <option value="">Selecciona un cliente…</option>
                                @foreach ($clientes as $c)
                                    <option value="{{ $c->id }}" @selected($val('cliente_id') == $c->id)>{{ $c->apellido }}, {{ $c->nombre }} — Doc. {{ $c->documento }}</option>
                                @endforeach
                            </select>
                            @error('cliente_id')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            @unless ($bloqueada)
                                <div class="help">¿No está en la lista? <a href="{{ route('clientes.create') }}" target="_blank">Registrar cliente nuevo</a> y recarga esta página.</div>
                            @endunless
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><span class="icon-chip sm"><x-icon name="map" :size="16" /></span> Lote</h3>
                        <div class="form-row-3">
                            <div class="field">
                                <label for="lote">Lote N°</label>
                                <input type="text" id="lote" name="lote" value="{{ $val('lote') }}" required maxlength="30" @class(['is-invalid' => $err('lote')])>
                                @error('lote')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="manzana">Manzana</label>
                                <input type="text" id="manzana" name="manzana" value="{{ $val('manzana') }}" required maxlength="30" @class(['is-invalid' => $err('manzana')])>
                                @error('manzana')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="superficie">Superficie <span class="optional">(opcional)</span></label>
                                <div class="input-suffix">
                                    <input type="number" id="superficie" name="superficie" value="{{ $num('superficie') }}" min="0" step="0.01" @class(['is-invalid' => $err('superficie')])>
                                    <span>m²</span>
                                </div>
                                @error('superficie')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><span class="icon-chip sm green"><x-icon name="calculator" :size="16" /></span> Condiciones de pago</h3>
                        <div class="form-row-3">
                            <div class="field">
                                <label for="fecha_venta">Fecha de venta</label>
                                <input type="date" id="fecha_venta" name="fecha_venta" value="{{ $val('fecha_venta') }}" required @disabled($bloqueada) @class(['is-invalid' => $err('fecha_venta')])>
                            </div>
                            <div class="field">
                                <label for="moneda">Moneda</label>
                                <select id="moneda" name="moneda" required @disabled($bloqueada)>
                                    @foreach (\App\Support\Moneda::LISTA as $codigo => $m)
                                        <option value="{{ $codigo }}" data-dec="{{ $m['decimales'] }}" data-sym="{{ $m['simbolo'] }}" @selected($val('moneda') === $codigo)>{{ $m['nombre'] }} ({{ $m['simbolo'] }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="precio_total">Precio total</label>
                                <input type="number" id="precio_total" name="precio_total" value="{{ $num('precio_total') }}" required min="0" step="0.01" @disabled($bloqueada) @class(['is-invalid' => $err('precio_total')])>
                                @error('precio_total')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>

                            <div class="field">
                                <label for="entrega_inicial">Entrega inicial</label>
                                <input type="number" id="entrega_inicial" name="entrega_inicial" value="{{ $num('entrega_inicial', 0) }}" min="0" step="0.01" @disabled($bloqueada) @class(['is-invalid' => $err('entrega_inicial')])>
                                @error('entrega_inicial')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="fecha_entrega">Fecha de entrega <span class="optional">(opcional)</span></label>
                                <input type="date" id="fecha_entrega" name="fecha_entrega" value="{{ $val('fecha_entrega') }}" @disabled($bloqueada)>
                            </div>
                            <div class="field">
                                <label for="tasa_interes">Tasa de interés anual</label>
                                <div class="input-suffix">
                                    <input type="number" id="tasa_interes" name="tasa_interes" value="{{ $num('tasa_interes', 0) }}" min="0" max="100" step="0.001" @disabled($bloqueada) @class(['is-invalid' => $err('tasa_interes')])>
                                    <span>%</span>
                                </div>
                                @error('tasa_interes')
                                    <div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>
                                @else
                                    <div class="help">0 = sin interés.</div>
                                @enderror
                            </div>

                            <div class="field">
                                <label for="cantidad_cuotas">Cantidad de cuotas</label>
                                <input type="number" id="cantidad_cuotas" name="cantidad_cuotas" value="{{ $val('cantidad_cuotas') }}" required min="1" max="360" step="1" @disabled($bloqueada) @class(['is-invalid' => $err('cantidad_cuotas')])>
                                @error('cantidad_cuotas')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="fecha_primer_vencimiento">Primer vencimiento</label>
                                <input type="date" id="fecha_primer_vencimiento" name="fecha_primer_vencimiento" value="{{ $val('fecha_primer_vencimiento') }}" required @disabled($bloqueada) @class(['is-invalid' => $err('fecha_primer_vencimiento')])>
                                <div class="help">Las demás vencen el mismo día de cada mes.</div>
                            </div>

                            <div class="field">
                                <label for="cuota_pactada">Cuota pactada <span class="optional">(opcional)</span></label>
                                <input type="number" id="cuota_pactada" name="cuota_pactada" value="{{ $num('cuota_pactada') }}" min="0" step="0.01" placeholder="Se calcula con la tasa" @disabled($bloqueada) @class(['is-invalid' => $err('cuota_pactada')])>
                                @error('cuota_pactada')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Monto fijo acordado; si se completa, no se usa la tasa.</div>@enderror
                            </div>
                        </div>

                        <h4 class="form-subtitle" style="margin:18px 0 10px;font-size:14px">Refuerzos <span class="optional">(opcional)</span></h4>
                        <div class="form-row-3">
                            <div class="field">
                                <label for="refuerzos_cantidad">Cantidad de refuerzos</label>
                                <input type="number" id="refuerzos_cantidad" name="refuerzos_cantidad" value="{{ $val('refuerzos_cantidad', 0) }}" min="0" max="50" step="1" @disabled($bloqueada) @class(['is-invalid' => $err('refuerzos_cantidad')])>
                                @error('refuerzos_cantidad')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">0 = sin refuerzos.</div>@enderror
                            </div>
                            <div class="field">
                                <label for="refuerzo_monto">Monto de cada refuerzo</label>
                                <input type="number" id="refuerzo_monto" name="refuerzo_monto" value="{{ $num('refuerzo_monto') }}" min="0" step="0.01" @disabled($bloqueada) @class(['is-invalid' => $err('refuerzo_monto')])>
                                @error('refuerzo_monto')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Se descuenta del monto a financiar.</div>@enderror
                            </div>
                            <div class="field">
                                <label for="fecha_primer_refuerzo">Primer refuerzo</label>
                                <input type="date" id="fecha_primer_refuerzo" name="fecha_primer_refuerzo" value="{{ $val('fecha_primer_refuerzo') }}" @disabled($bloqueada) @class(['is-invalid' => $err('fecha_primer_refuerzo')])>
                                @error('fecha_primer_refuerzo')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="refuerzo_cada_meses">Cada</label>
                                <div class="input-suffix">
                                    <input type="number" id="refuerzo_cada_meses" name="refuerzo_cada_meses" value="{{ $val('refuerzo_cada_meses', 12) }}" min="1" max="60" step="1" @disabled($bloqueada) @class(['is-invalid' => $err('refuerzo_cada_meses')])>
                                    <span>meses</span>
                                </div>
                                @error('refuerzo_cada_meses')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">12 = uno por año.</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><span class="icon-chip sm rose"><x-icon name="clock" :size="16" /></span> Mora por atraso</h3>
                        <div class="form-row-3">
                            <div class="field">
                                <label for="mora_tasa">Mora sobre el saldo de la cuota</label>
                                <div class="input-suffix">
                                    <input type="number" id="mora_tasa" name="mora_tasa" value="{{ $num('mora_tasa', 0) }}" min="0" max="100" step="0.001" @class(['is-invalid' => $err('mora_tasa')])>
                                    <span>%</span>
                                </div>
                                @error('mora_tasa')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">0 = esta venta no cobra mora.</div>@enderror
                            </div>
                            <div class="field">
                                <label for="mora_dias_gracia">Días de gracia</label>
                                <div class="input-suffix">
                                    <input type="number" id="mora_dias_gracia" name="mora_dias_gracia" value="{{ $val('mora_dias_gracia', 0) }}" min="0" max="365" step="1" @class(['is-invalid' => $err('mora_dias_gracia')])>
                                    <span>días</span>
                                </div>
                                @error('mora_dias_gracia')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="mora_tope">Tope <span class="optional">(opcional)</span></label>
                                <div class="input-suffix">
                                    <input type="number" id="mora_tope" name="mora_tope" value="{{ $num('mora_tope') }}" min="0" max="1000" step="0.01" placeholder="Sin tope" @class(['is-invalid' => $err('mora_tope')])>
                                    <span>%</span>
                                </div>
                                @error('mora_tope')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">Máx. de mora sobre la cuota.</div>@enderror
                            </div>
                        </div>
                        <div class="form-row-3">
                            <div class="field">
                                <label for="mora_punitorio">Interés punitorio</label>
                                <div class="input-suffix">
                                    <input type="number" id="mora_punitorio" name="mora_punitorio" value="{{ $num('mora_punitorio', 0) }}" min="0" max="100" step="0.01" @class(['is-invalid' => $err('mora_punitorio')])>
                                    <span>% del moratorio</span>
                                </div>
                                @error('mora_punitorio')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@else<div class="help">0 = sin punitorio.</div>@enderror
                            </div>
                        </div>
                        @unless ($moraActiva)
                            <div class="help" style="margin-top:-4px"><x-icon name="alert-circle" :size="13" /> La mora está desactivada en los parámetros generales: no se cobrará hasta activarla.</div>
                        @endunless
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><span class="icon-chip sm amber"><x-icon name="file-text" :size="16" /></span> Observaciones</h3>
                        <div class="field">
                            <textarea id="observaciones" name="observaciones" rows="3" placeholder="Notas internas de la venta (opcional)">{{ $val('observaciones') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <span class="icon-chip sm"><x-icon name="list" :size="16" /></span>
                        <div>
                            <h2>Vista previa de cuotas</h2>
                            <p>Se actualiza mientras escribes. Al guardar se generan estas cuotas.</p>
                        </div>
                    </div>
                    <div class="table-wrap preview-scroll">
                        <table class="table-sm">
                            <thead><tr><th>N°</th><th>Vencimiento</th><th class="num">Capital</th><th class="num">Interés</th><th class="num">Cuota</th><th class="num">Saldo</th></tr></thead>
                            <tbody id="preview-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <aside class="venta-side">
                <div class="card">
                    <div class="cuota-destacada">
                        <div class="label">Valor de la cuota</div>
                        <div class="valor" id="sum-cuota">—</div>
                        <div class="sub" id="sum-cuota-sub"></div>
                    </div>
                    <div class="card-body">
                        <ul class="summary">
                            <li><span>Precio total</span><strong id="sum-total">—</strong></li>
                            <li><span>Entrega inicial</span><strong id="sum-entrega">—</strong></li>
                            <li><span>Monto a financiar</span><strong id="sum-financiado">—</strong></li>
                            <li><span>Intereses</span><strong id="sum-intereses">—</strong></li>
                            <li><span>Total en cuotas</span><strong id="sum-total-cuotas">—</strong></li>
                            <li class="total"><span>Total a pagar</span><strong id="sum-total-final">—</strong></li>
                        </ul>
                    </div>
                    <div class="card-foot">
                        <a href="{{ $editing ? route('ventas.show', $venta) : route('ventas.index') }}" class="btn">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><x-icon name="save" :size="16" /> {{ $editing ? 'Guardar' : 'Generar venta' }}</button>
                    </div>
                </div>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/ventas.js') }}?v={{ filemtime(public_path('js/ventas.js')) }}" defer></script>
@endpush
