@props([
    'name' => null,
    'size' => 'size-9 text-sm',
])

@php
    $name = trim((string) $name);
    $parts = preg_split('/\s+/u', $name) ?: [];
    $initials = mb_strtoupper(count($parts) >= 2
        ? mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1)
        : mb_substr($name, 0, 2));
    // Each person keeps one colour, so the voices of a discussion can be told apart.
    $tone = in_array($name, ['', 'Utente eliminato'], true)
        ? 'bg-line text-muted'
        : 'bg-(--cover-soft) text-(--cover-ink) recapp-tone-'.(crc32($name) % \App\Support\CourseCover::TONES);
@endphp

<span
    aria-label="{{ $name !== '' ? $name : 'Studente RecApp' }}"
    {{ $attributes->merge(['class' => "{$size} relative grid shrink-0 place-items-center overflow-hidden rounded-full font-bold {$tone}"]) }}
>{{ $name !== '' ? $initials : 'R' }}</span>
