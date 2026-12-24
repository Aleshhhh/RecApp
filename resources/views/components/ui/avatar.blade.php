@props([
    'name' => null,
    'size' => 'size-9',
    'tone' => 'default',
])

@php
    $toneClass = $tone === 'rail'
        ? 'border-rail-line bg-rail-active text-rail-ink'
        : 'border-brand-border bg-brand-soft text-brand';
@endphp

@if (is_string($name) && trim($name) !== '')
    @php
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $initials = count($parts) >= 2
            ? mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1))
            : mb_strtoupper(mb_substr(trim($name), 0, 2));
    @endphp
    <span
        aria-label="{{ trim($name) }}"
        {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-md border text-sm font-semibold {$toneClass}"]) }}
    >{{ $initials }}</span>
@else
    <span
        aria-label="Studente RECAPP"
        {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-md border text-sm font-semibold {$toneClass}"]) }}
    >R</span>
@endif
