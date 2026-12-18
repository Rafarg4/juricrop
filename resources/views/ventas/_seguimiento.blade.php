<div class="card tab-panel" data-panel="seguimiento" id="tab-seguimiento">
    <div class="card-head">
        <span class="icon-chip sm green"><x-icon name="message" :size="16" /></span>
        <div><h2>Seguimiento</h2><p>Llamadas, visitas, compromisos de pago y otras novedades de la venta.</p></div>
    </div>

    <form method="POST" action="{{ route('seguimientos.store', $venta) }}" class="seg-form no-print">
        @csrf
        <div class="field seg-fecha">
            <label for="seg-fecha">Fecha</label>
            <input type="date" id="seg-fecha" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required @class(['is-invalid' => $errors->has('fecha')])>
            @error('fecha')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
        </div>
        <div class="field seg-desc">
            <label for="seg-descripcion">Descripción</label>
            <textarea id="seg-descripcion" name="descripcion" rows="2" maxlength="2000" required placeholder="Ej.: Se llamó al cliente, se comprometió a pagar la cuota 5 el viernes." @class(['is-invalid' => $errors->has('descripcion')])>{{ old('descripcion') }}</textarea>
            @error('descripcion')<div class="error"><x-icon name="alert-circle" :size="14" /> {{ $message }}</div>@enderror
        </div>
        <div class="seg-accion">
            <button type="submit" class="btn btn-primary"><x-icon name="plus" :size="16" /> Agregar</button>
        </div>
    </form>

    @if ($seguimientos->isEmpty())
        <div class="empty" style="padding:30px 24px">
            <p style="margin:0">Todavía no hay seguimientos cargados para esta venta.</p>
        </div>
    @else
        <ul class="seg-lista">
            @foreach ($seguimientos as $s)
                <li class="seg-item">
                    <div class="seg-dia">
                        <strong>{{ $s->fecha->format('d') }}</strong>
                        <span>{{ $s->fecha->translatedFormat('M Y') }}</span>
                    </div>
                    <div class="seg-cuerpo">
                        <div class="seg-texto">{{ $s->descripcion }}</div>
                        <div class="seg-meta">
                            <x-icon name="user" :size="12" /> {{ $s->user?->name ?? 'Usuario eliminado' }}
                            · cargado el {{ $s->created_at->format('d/m/Y H:i') }}
                        </div>
                    </div>
                    @if ($s->puedeEliminar(auth()->user()))
                        <form method="POST" action="{{ route('seguimientos.destroy', $s) }}" class="no-print" data-confirm="¿Eliminar este seguimiento?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-icon danger" title="Eliminar" aria-label="Eliminar seguimiento"><x-icon name="trash" :size="15" /></button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
