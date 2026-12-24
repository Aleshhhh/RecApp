@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'submit',
])

@php
    $base = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition-colors disabled:opacity-60';
    $classes = match ($variant) {
        'secondary' => "{$base} border border-line bg-white text-ink hover:border-brand hover:text-brand",
        'subtle' => "{$base} text-brand hover:bg-[#efedff]",
        'danger' => "{$base} bg-red-700 text-white hover:bg-red-800",
        'icon' => 'inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-[#eeeff8] hover:text-brand',
        default => "{$base} bg-brand text-white hover:bg-[#3930ae]",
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
