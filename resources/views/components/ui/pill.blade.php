@props(['tone' => 'violet'])

@php
    $tones = [
        'violet' => 'bg-brand-soft text-brand-ink',
        'blue' => 'bg-info-soft text-info',
        'teal' => 'bg-success-soft text-success',
        'orange' => 'bg-warning-soft text-warning',
        'pink' => 'bg-accent-soft text-accent',
        'neutral' => 'bg-surface text-muted',
        'danger' => 'bg-danger-soft text-danger',
        'solid' => 'bg-brand text-white',
    ];
    $toneClass = $tones[$tone] ?? $tones['violet'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex max-w-full items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold wrap-break-word {$toneClass}"]) }}>
    {{ $slot }}
</span>
