@props([
    'title',
    'to' => null,
    'link' => 'Vedi tutto',
])

<div {{ $attributes->merge(['class' => 'mb-3 flex min-h-11 flex-wrap items-center justify-between gap-x-2']) }}>
    <h2 class="font-display text-xl font-extrabold tracking-[-.035em]">{{ $title }}</h2>
    @if ($to)
        <a href="{{ $to }}" class="flex min-h-11 items-center gap-2 rounded-lg font-bold text-brand hover:underline">
            {{ $link }}
            <x-ui.icon name="arrow-right" :size="15" />
        </a>
    @endif
</div>
