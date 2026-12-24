@props([
    'title',
    'description' => null,
    'kicker' => null,
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-line pb-5']) }}>
    <div class="min-w-0">
        <h1 class="text-xl font-semibold tracking-[-0.02em] text-balance text-ink sm:text-2xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 max-w-[66ch] text-[13px] leading-relaxed text-pretty text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($action)
        <div class="shrink-0">{{ $action }}</div>
    @endisset
</div>
