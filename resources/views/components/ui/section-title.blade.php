@props([
    'title',
    'to' => null,
    'link' => 'Vedi tutto',
])

<div {{ $attributes->merge(['class' => 'mb-4 flex min-h-9 flex-wrap items-center justify-between gap-x-3']) }}>
    <h2 class="font-display text-lg font-bold tracking-[-0.02em] text-ink">{{ $title }}</h2>
    @if ($to)
        <a href="{{ $to }}" class="inline-flex min-h-9 items-center rounded-lg px-2 text-sm font-semibold text-brand transition-colors hover:bg-brand-soft">
            {{ $link }}
        </a>
    @endif
</div>
