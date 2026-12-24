@props(['value' => 0])

<div
    role="progressbar"
    aria-label="Completamento"
    aria-valuenow="{{ max(0, min(100, (int) $value)) }}"
    aria-valuemin="0"
    aria-valuemax="100"
    {{ $attributes->merge(['class' => 'h-2 overflow-hidden rounded-full bg-[#edecf7]']) }}
>
    <div class="h-full rounded-full bg-[#6556e5]" style="width: {{ max(0, min(100, (int) $value)) }}%"></div>
</div>
