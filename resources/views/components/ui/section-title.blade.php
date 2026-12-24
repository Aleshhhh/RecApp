@props([
    'title',
    'to' => null,
    'link' => 'Vedi tutto',
])

<div {{ $attributes->merge(['class' => 'mb-3 flex min-h-9 flex-wrap items-center justify-between gap-x-3']) }}>
    <h2 class="font-display text-lg font-bold tracking-[-0.015em] text-ink">{{ $title }}</h2>
    @if ($to)
        <a href="{{ $to }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-md text-sm font-semibold text-brand hover:underline">
            {{ $link }}
            <x-ui.icon name="arrow-right" :size="15" />
        </a>
    @endif
</div>
