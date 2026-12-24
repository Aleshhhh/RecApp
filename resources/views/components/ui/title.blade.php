@props([
    'title',
    'description' => null,
    'kicker' => null,
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-line pb-5']) }}>
    <div class="min-w-0">
        <h1 class="font-display text-2xl font-bold tracking-[-0.02em] text-balance text-ink sm:text-3xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1.5 max-w-[70ch] text-sm text-pretty text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($action)
        <div class="shrink-0">{{ $action }}</div>
    @endisset
</div>
