@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'submit',
])

@php
    $press = 'transition-[color,background-color,border-color,scale] duration-160 ease-out motion-safe:active:scale-[0.97]';
    $base = "inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-bold wrap-break-word disabled:opacity-60 {$press}";
    $classes = match ($variant) {
        'secondary' => "{$base} border border-line bg-panel text-ink hover:border-brand hover:text-brand",
        'soft' => "{$base} bg-brand-soft text-brand hover:bg-brand/20",
        'subtle' => "{$base} text-brand hover:bg-brand-soft",
        'quiet' => "{$base} text-muted hover:bg-line/60 hover:text-ink",
        'danger' => "{$base} bg-red-700 text-white hover:bg-red-800",
        'danger-subtle' => "{$base} text-danger hover:bg-danger-soft",
        'icon' => "inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-brand-soft hover:text-brand {$press}",
        default => "{$base} bg-brand text-white hover:bg-brand-hover",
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
