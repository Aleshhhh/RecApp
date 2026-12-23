@props([
    'title',
    'description' => null,
    'kicker' => null,
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end justify-between gap-4']) }}>
    <div>
        @if ($kicker)
            <p class="mb-2 font-bold text-brand">{{ $kicker }}</p>
        @endif
        <h1 class="font-display text-3xl font-extrabold tracking-[-.045em] md:text-4xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-3xl text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
