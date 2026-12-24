@props(['tone' => 'violet'])

@php
    $tones = [
        'violet' => 'bg-[#eeebff] text-[#4e3cc0]',
        'blue' => 'bg-[#e8f1ff] text-[#2459a6]',
        'teal' => 'bg-[#dff6ef] text-[#146b56]',
        'orange' => 'bg-[#fff0db] text-[#8e4c13]',
        'pink' => 'bg-[#fde9f3] text-[#9b3967]',
        'neutral' => 'bg-surface text-muted',
        'danger' => 'bg-[#fdecec] text-[#a32929]',
    ];
    $toneClass = $tones[$tone] ?? $tones['violet'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold {$toneClass}"]) }}>
    {{ $slot }}
</span>
