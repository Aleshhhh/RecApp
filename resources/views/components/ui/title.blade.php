@props([
    'title',
    'description' => null,
    'kicker' => null,
])

<div {{ $attributes->merge(['class' => 'mb-7 flex flex-wrap items-end justify-between gap-4']) }}>
    <div class="min-w-0">
        <h1 class="font-display text-2xl font-bold tracking-[-0.025em] text-balance text-ink sm:text-[2rem] sm:leading-[1.15]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-[66ch] text-sm leading-relaxed text-pretty text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($action)
        <div class="shrink-0">{{ $action }}</div>
    @endisset
</div>
