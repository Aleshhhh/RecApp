@props(['badge', 'size' => 96, 'raw' => false, 'live' => false, 'spins' => 0])

{{--
    A photograph of the 3D medal in resources/js/badges/pins.js. A badge nobody has drawn yet shows its icon.
    With `live` the medal takes the place of its photograph and can be turned with the pointer (live.js);
    `spins` is how many turns it makes when it appears.
--}}
@php
    $photo = 'images/badges/'.$badge['slug'];
    $drawn = once(static fn (): bool => is_file(public_path("{$photo}.webp")));
    $medal = $live ? [
        'slug' => $badge['slug'],
        'raw' => $raw,
        'spins' => $spins,
        'engraving' => match (true) {
            $raw => [$badge['name'], 'Da sbloccare', "{$badge['progress_current']} di {$badge['progress_target']}"],
            isset($badge['name']) => [$badge['name'], auth()->user()->name, ($badge['awarded_at'] ?? now())->timezone(config('app.timezone'))->format('d/m/Y')],
            default => ['RecApp', 'Il tuo nome qui', ''],
        },
    ] : null;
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
        @if ($medal !== null) data-pin="{{ json_encode($medal, JSON_THROW_ON_ERROR) }}" @endif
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
