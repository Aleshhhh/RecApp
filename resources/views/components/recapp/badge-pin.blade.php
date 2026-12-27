@props(['badge', 'size' => 96, 'raw' => false])

{{-- A photograph of the 3D pin in resources/js/badges/pins.js. A badge nobody has drawn yet shows its icon. --}}
@php
    $photo = 'images/badges/'.$badge['slug'];
    $drawn = once(static fn (): bool => is_file(public_path("{$photo}.webp")));
@endphp

@if ($drawn)
    <img
        src="{{ asset($raw ? "{$photo}-raw.webp" : "{$photo}.webp") }}"
        @unless ($raw)
            srcset="{{ asset("{$photo}-small.webp") }} 96w, {{ asset("{$photo}.webp") }} 320w"
            sizes="{{ $size }}px"
        @endunless
        width="{{ $size }}"
        height="{{ $size }}"
        loading="lazy"
        decoding="async"
        {{ $attributes->merge(['alt' => ''])->class('recapp-pin') }}
    >
@else
    <span {{ $attributes->except('alt')->class(['inline-grid shrink-0 place-items-center rounded-full p-[22%]', $raw ? 'bg-surface text-muted' : 'bg-brand-soft text-brand']) }}>
        <x-ui.icon :name="$badge['icon_key']" :size="(int) round($size * 0.5)" />
        @if ($attributes->get('alt'))
            <span class="sr-only">{{ $attributes->get('alt') }}</span>
        @endif
    </span>
@endif
