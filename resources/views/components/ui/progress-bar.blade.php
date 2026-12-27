@props([
    'value' => 0,
    'label' => 'Completamento',
])

@php
    $percent = max(0, min(100, (int) $value));
@endphp

<div
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuenow="{{ $percent }}"
    aria-valuemin="0"
    aria-valuemax="100"
    {{ $attributes->merge(['class' => 'h-2 overflow-hidden rounded-full bg-line']) }}
>
    <div class="h-full rounded-full bg-current text-brand transition-[width] duration-300 ease-out recapp-w-{{ $percent }}"></div>
</div>
