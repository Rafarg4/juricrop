@props(['user', 'size' => null])
@php
    $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $tone = $user->role?->tone();
@endphp
<div {{ $attributes->class(['avatar', 'dev' => $tone === 'dev', 'sky' => $tone === 'sky', 'lg' => $size === 'lg']) }}>{{ $initials }}</div>
