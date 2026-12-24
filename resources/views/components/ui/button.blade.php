@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'submit',
])

@php
    $base = 'inline-flex min-h-10 sm:min-h-9 items-center justify-center gap-1.5 rounded-md px-3.5 py-1.5 text-[13px] font-medium transition-colors duration-150 disabled:opacity-50';
    $classes = match ($variant) {
        'secondary' => "{$base} border border-line-strong bg-panel text-ink hover:bg-surface-subtle",
        'subtle' => "{$base} text-muted hover:bg-surface-subtle hover:text-ink",
        'danger' => "{$base} bg-danger-solid text-white hover:bg-danger-solid-hover",
        'icon' => 'inline-grid min-h-10 min-w-10 sm:min-h-8 sm:min-w-8 place-items-center rounded-md text-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink',
        default => "{$base} bg-brand text-brand-contrast hover:bg-brand-hover",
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
