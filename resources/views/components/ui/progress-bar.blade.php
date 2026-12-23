@props(['value' => 0, 'expr' => null])

@if ($expr)
    <div
        role="progressbar"
        aria-label="Completamento"
        x-bind:aria-valuenow="{{ $expr }}"
        aria-valuemin="0"
        aria-valuemax="100"
        {{ $attributes->merge(['class' => 'h-2 overflow-hidden rounded-full bg-[#edecf7]']) }}
    >
        <div class="h-full rounded-full bg-[#6556e5] transition-all" x-bind:style="`width: ${Math.max(0, Math.min(100, {{ $expr }}))}%`"></div>
    </div>
@else
    <div
        role="progressbar"
        aria-label="Completamento"
        aria-valuenow="{{ (int) $value }}"
        aria-valuemin="0"
        aria-valuemax="100"
        {{ $attributes->merge(['class' => 'h-2 overflow-hidden rounded-full bg-[#edecf7]']) }}
    >
        <div class="h-full rounded-full bg-[#6556e5]" style="width: {{ max(0, min(100, (int) $value)) }}%"></div>
    </div>
@endif
