@props([
    'title' => 'Nessun risultato',
    'description' => 'Prova a modificare i filtri o a iniziare una nuova attività.',
    'heading' => 'h3',
])

@php
    $tag = in_array($heading, ['h1', 'h2', 'h3'], true) ? $heading : 'h3';
    $headingClass = $tag === 'h1'
        ? 'font-display text-2xl font-bold tracking-[-0.02em] text-ink'
        : 'font-display text-base font-bold text-ink';
@endphp

<div {{ $attributes->merge(['class' => 'grid justify-items-center gap-2.5 rounded-xl border border-dashed border-line-strong bg-surface p-10 text-center']) }}>
    <span class="grid size-11 place-items-center rounded-xl bg-brand-soft text-brand">
        <x-ui.icon name="file-text" :size="20" />
    </span>
    <{{ $tag }} class="{{ $headingClass }}">{{ $title }}</{{ $tag }}>
    <p class="max-w-md text-sm text-muted text-pretty">{{ $description }}</p>
    @isset($action)
        <div class="mt-2">{{ $action }}</div>
    @endisset
</div>
