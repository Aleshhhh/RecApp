@props(['value', 'size' => 15])

{{-- The gold row is cut at the exact average. The number is always written next to it. --}}
<span aria-hidden="true" {{ $attributes->class('relative inline-flex shrink-0 text-line') }}>
    @for ($i = 0; $i < 5; $i++)
        <x-ui.icon name="star" :size="$size" class="fill-current" />
    @endfor
    <span class="absolute inset-y-0 left-0 flex overflow-hidden text-star recapp-w-{{ (int) round(max(0, min(5, (float) $value)) * 20) }}">
        @for ($i = 0; $i < 5; $i++)
            <x-ui.icon name="star" :size="$size" class="fill-current" />
        @endfor
    </span>
</span>
