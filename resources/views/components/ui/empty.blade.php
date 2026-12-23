@props([
    'title' => 'Nessun risultato',
    'description' => 'Prova a modificare i filtri o a iniziare una nuova attività.',
])

<div {{ $attributes->merge(['class' => 'grid justify-items-center gap-2 rounded-2xl border border-line bg-white p-8 text-center']) }}>
    <span class="grid size-11 place-items-center rounded-xl bg-[#eeebff] text-brand">
        <x-ui.icon name="file-text" :size="20" />
    </span>
    <h3 class="font-display font-extrabold">{{ $title }}</h3>
    <p class="text-muted">{{ $description }}</p>
    @isset($action)
        <div class="mt-1">{{ $action }}</div>
    @endisset
</div>
