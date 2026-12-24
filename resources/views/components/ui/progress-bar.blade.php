@props(['value' => 0])

@php
    $percent = max(0, min(100, (int) $value));
@endphp

<div
    role="progressbar"
    aria-label="Completamento"
    aria-valuenow="{{ $percent }}"
    aria-valuemin="0"
    aria-valuemax="100"
    {{ $attributes->merge(['class' => 'h-2 overflow-hidden rounded-full bg-[#edecf7]']) }}
>
    <div class="h-full rounded-full bg-[#6556e5] recapp-w-{{ $percent }}"></div>
</div>
