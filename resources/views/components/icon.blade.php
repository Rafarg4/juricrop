@props(['name', 'size' => 18])
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'icon']) }}>{!! \App\Support\Icon::PATHS[$name] ?? \App\Support\Icon::PATHS['layers'] !!}</svg>
