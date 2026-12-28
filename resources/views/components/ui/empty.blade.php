@props([
    'title' => 'Nessun risultato',
    'description' => 'Prova a modificare i filtri o a iniziare una nuova attività.',
    'heading' => 'h3',
    'icon' => 'file-text',
])

@php
    $tag = in_array($heading, ['h1', 'h2', 'h3'], true) ? $heading : 'h3';
    $headingClass = $tag === 'h1' ? 'font-display text-2xl font-extrabold' : 'font-display font-extrabold';
@endphp

<div {{ $attributes->merge(['class' => 'grid justify-items-center gap-2 rounded-2xl border border-line bg-panel p-8 text-center']) }}>
    <span class="grid size-11 place-items-center rounded-xl bg-brand-soft text-brand">
        <x-ui.icon :name="$icon" :size="22" />
    </span>
    <{{ $tag }} class="{{ $headingClass }}">{{ $title }}</{{ $tag }}>
    <p class="text-muted">{{ $description }}</p>
    @isset($action)
        <div class="mt-1">{{ $action }}</div>
    @endisset
</div>
