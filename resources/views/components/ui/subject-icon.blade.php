@props([
    'icon' => 'book-open',
    'color' => 'violet',
    'size' => 21,
])

@php
    $tones = [
        'violet' => 'bg-[#eeebff] text-[#4e3cc0]',
        'blue' => 'bg-[#e8f1ff] text-[#2459a6]',
        'teal' => 'bg-[#dff6ef] text-[#146b56]',
        'orange' => 'bg-[#fff0db] text-[#8e4c13]',
        'pink' => 'bg-[#fde9f3] text-[#9b3967]',
    ];
    $toneClass = $tones[$color] ?? $tones['violet'];
@endphp

<span {{ $attributes->merge(['class' => "grid size-11 shrink-0 place-items-center rounded-xl {$toneClass}"]) }}>
    <x-ui.icon :name="$icon" :size="$size" />
</span>
