@props([
    'title',
    'description' => null,
    'icon' => null,
    'tone' => 0,
])

{{-- With "icon" the section shows its own notebook (ADR-013): the tone is its step in the guide, so the two match. --}}
<div {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-4']) }}>
    <div class="grid min-w-0 items-center gap-x-4 gap-y-2 {{ $icon !== null ? 'grid-cols-[auto_minmax(0,1fr)] sm:gap-x-5' : '' }}">
        @if ($icon !== null)
            <span aria-hidden="true" class="recapp-cover-tile recapp-cover-tile-title recapp-tone-{{ $tone % \App\Support\CourseCover::TONES }} grid place-items-center sm:row-span-2">
                <x-ui.icon :name="$icon" :size="22" :stroke-width="1.7" />
            </span>
        @endif
        <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em] md:text-4xl">{{ $title }}</h1>
        @if ($description)
            <p class="max-w-3xl text-muted {{ $icon !== null ? 'max-sm:col-span-full' : '' }}">{{ $description }}</p>
        @endif
    </div>
    @isset($action)
        <div class="max-w-full shrink-0">{{ $action }}</div>
    @endisset
</div>
