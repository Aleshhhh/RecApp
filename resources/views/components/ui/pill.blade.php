@props(['tone' => 'brand'])

@php
    $tones = [
        'brand' => 'border-brand-border bg-brand-soft text-brand',
        'violet' => 'border-brand-border bg-brand-soft text-brand',
        'blue' => 'border-info-border bg-info-soft text-info',
        'info' => 'border-info-border bg-info-soft text-info',
        'teal' => 'border-success-border bg-success-soft text-success',
        'success' => 'border-success-border bg-success-soft text-success',
        'orange' => 'border-warning-border bg-warning-soft text-warning',
        'warning' => 'border-warning-border bg-warning-soft text-warning',
        'danger' => 'border-danger-border bg-danger-soft text-danger',
        'pink' => 'border-line bg-surface-subtle text-muted',
        'neutral' => 'border-line bg-surface-subtle text-muted',
    ];
    $toneClass = $tones[$tone] ?? $tones['brand'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium {$toneClass}"]) }}>
    {{ $slot }}
</span>
