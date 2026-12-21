{{-- Estado del lote. Quien puede editar lo cambia en el momento con el selector; los demás solo lo ven. --}}
@if (auth()->user()->puedeEditar())
    <form method="POST" action="{{ route('loteamientos.estado', $lote) }}" style="margin:0">
        @csrf
        @method('PATCH')
        <select name="disponibilidad" onchange="this.form.submit()" aria-label="Estado de {{ $lote->titulo }}" title="Cambiar estado" class="estado-select badge {{ $lote->disponibilidad_badge }}">
            @foreach (\App\Models\Loteamiento::DISPONIBILIDADES as $clave => $d)
                <option value="{{ $clave }}" @selected($lote->disponibilidad === $clave)>{{ $d['nombre'] }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-sm">Cambiar</button></noscript>
    </form>
@else
    <span class="badge {{ $lote->disponibilidad_badge }}">{{ $lote->disponibilidad_nombre }}</span>
@endif
