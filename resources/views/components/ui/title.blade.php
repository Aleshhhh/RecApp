@props([
    'title',
    'description' => null,
    'kicker' => null,
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end justify-between gap-4']) }}>
    <div class="min-w-0">
        <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em] text-balance md:text-4xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-3xl text-pretty text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($action)
        <div class="max-w-full shrink-0">{{ $action }}</div>
    @endisset
</div>
