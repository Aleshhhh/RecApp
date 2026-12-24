@props([
    'title',
    'to' => null,
    'link' => 'Vedi tutto',
])

<div {{ $attributes->merge(['class' => 'mb-3 flex min-h-8 flex-wrap items-center justify-between gap-x-3']) }}>
    <h2 class="text-[15px] font-semibold tracking-[-0.015em] text-ink">{{ $title }}</h2>
    @if ($to)
        <a href="{{ $to }}" class="text-[13px] font-medium text-accent hover:underline">
            {{ $link }}
        </a>
    @endif
</div>
