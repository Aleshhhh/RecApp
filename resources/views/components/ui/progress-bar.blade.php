@props([
    'value' => 0,
    'label' => 'Completamento',
    'tone' => 'brand',
])

@php
    $percent = max(0, min(100, (int) $value));
    $fillClass = $tone === 'success' ? 'bg-success' : 'bg-brand';
@endphp

<div
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuenow="{{ $percent }}"
    aria-valuemin="0"
    aria-valuemax="100"
    {{ $attributes->merge(['class' => 'h-2 overflow-hidden rounded-full bg-surface-subtle']) }}
>
    <div class="h-full rounded-full {{ $fillClass }} transition-[width] duration-300 ease-out recapp-w-{{ $percent }}"></div>
</div>
