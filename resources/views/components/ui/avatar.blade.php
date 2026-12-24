@props([
    'name' => null,
    'size' => 'size-8',
    'tone' => 'default',
])

@if (is_string($name) && trim($name) !== '')
    @php
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $initials = count($parts) >= 2
            ? mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1))
            : mb_strtoupper(mb_substr(trim($name), 0, 2));
    @endphp
    <span
        aria-label="{{ trim($name) }}"
        {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-full border border-line-strong bg-surface-subtle text-[11px] font-semibold text-ink"]) }}
    >{{ $initials }}</span>
@else
    <span
        aria-label="Studente RecApp"
        {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-full border border-line-strong bg-surface-subtle text-[11px] font-semibold text-ink"]) }}
    >R</span>
@endif
