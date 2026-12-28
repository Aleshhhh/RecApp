@props(['value'])

{{-- A place in a ranking: the first three wear their medal. --}}
<span {{ $attributes->class([
    'grid size-9 place-items-center rounded-full font-display font-extrabold tabular-nums',
    match ($value) {
        1 => 'recapp-medal-gold recapp-medal',
        2 => 'recapp-medal-silver recapp-medal',
        3 => 'recapp-medal-bronze recapp-medal',
        default => 'text-muted',
    },
]) }}><span class="sr-only">Posizione </span>{{ $value }}</span>
