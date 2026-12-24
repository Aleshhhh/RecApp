@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'submit',
])

@php
    $base = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-colors duration-150 disabled:opacity-60';
    $classes = match ($variant) {
        'secondary' => "{$base} border border-line-strong bg-panel text-ink shadow-2xs hover:border-brand/50 hover:bg-surface hover:text-brand",
        'subtle' => "{$base} text-brand hover:bg-brand-soft",
        'danger' => "{$base} bg-danger-solid text-white shadow-2xs hover:bg-danger-solid-hover",
        'icon' => 'inline-grid min-h-11 min-w-11 place-items-center rounded-lg text-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink',
        default => "{$base} bg-brand text-brand-contrast shadow-xs hover:bg-brand-hover",
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
