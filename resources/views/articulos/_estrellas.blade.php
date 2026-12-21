{{-- Calificación de 0 a 5 con estrellas (redondea a la entera más cercana). --}}
@php $llenas = (int) round((float) ($valor ?? 0)); @endphp
<span class="estrellas {{ $clase ?? '' }}" title="{{ number_format((float) ($valor ?? 0), 1, ',', '') }} de 5" aria-label="{{ number_format((float) ($valor ?? 0), 1, ',', '') }} de 5">@for ($i = 1; $i <= 5; $i++)<span @class(['vacia' => $i > $llenas])>★</span>@endfor</span>
