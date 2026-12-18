@props(['slug'])
@php $e = \App\Support\Empresa::LISTA[$slug] ?? null; @endphp
@if ($e)
    <span {{ $attributes->class('emp-badge') }} style="--c: {{ $e['color'] }}"><span class="emp-dot"></span>{{ $e['nombre'] }}</span>
@endif
