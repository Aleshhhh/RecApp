@props([
    'value' => 0,
    'label' => 'Completamento',
    'steps' => 0,
])

@php
    $percent = max(0, min(100, (int) $value));
@endphp

{{-- With "steps" the bar is cut in one piece per step of the plan: how many are left is read without counting. --}}
<div
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuenow="{{ $percent }}"
    aria-valuemin="0"
    aria-valuemax="100"
    {{ $attributes->class(['h-2 overflow-hidden rounded-full bg-line', "recapp-steps-{$steps}" => $steps >= 2 && $steps <= 12]) }}
>
    <div class="h-full rounded-full bg-current text-brand transition-[width] duration-300 ease-out recapp-w-{{ $percent }}"></div>
</div>
