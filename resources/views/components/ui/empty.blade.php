@props([
    'title' => 'Nessun risultato',
    'description' => 'Prova a modificare i filtri o a iniziare una nuova attività.',
    'heading' => 'h3',
])

@php
    $tag = in_array($heading, ['h1', 'h2', 'h3'], true) ? $heading : 'h3';
    $headingClass = $tag === 'h1'
        ? 'text-xl font-semibold tracking-[-0.02em] text-ink'
        : 'text-sm font-semibold text-ink';
@endphp

<div {{ $attributes->merge(['class' => 'grid justify-items-center gap-2 rounded-lg border border-dashed border-line-strong bg-surface p-8 text-center']) }}>
    <x-ui.icon name="file-text" :size="20" class="text-muted" />
    <{{ $tag }} class="{{ $headingClass }}">{{ $title }}</{{ $tag }}>
    <p class="max-w-md text-[13px] text-muted text-pretty">{{ $description }}</p>
    @isset($action)
        <div class="mt-2">{{ $action }}</div>
    @endisset
</div>
