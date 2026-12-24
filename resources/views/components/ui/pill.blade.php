@props(['tone' => 'neutral'])

@php
    $tones = [
        'brand' => 'border-line-strong bg-surface-subtle text-ink',
        'violet' => 'border-line-strong bg-surface-subtle text-ink',
        'blue' => 'border-line bg-surface-subtle text-muted',
        'info' => 'border-accent-border bg-accent-soft text-accent',
        'teal' => 'border-success-border bg-success-soft text-success',
        'success' => 'border-success-border bg-success-soft text-success',
        'orange' => 'border-warning-border bg-warning-soft text-warning',
        'warning' => 'border-warning-border bg-warning-soft text-warning',
        'danger' => 'border-danger-border bg-danger-soft text-danger',
        'pink' => 'border-line bg-surface-subtle text-muted',
        'neutral' => 'border-line bg-surface-subtle text-muted',
    ];
    $toneClass = $tones[$tone] ?? $tones['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded border px-1.5 py-0.5 text-[11px] leading-4 font-medium {$toneClass}"]) }}>
    {{ $slot }}
</span>
