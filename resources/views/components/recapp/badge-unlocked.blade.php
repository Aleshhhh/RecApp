@props(['badges'])

{{-- Shown once, on the first page after the student wins one or more badges. --}}
<div role="status" class="mb-5 flex flex-wrap items-center gap-x-5 gap-y-3 rounded-2xl border border-brand/40 bg-brand-soft px-5 py-4 text-brand-ink">
    <span class="flex -space-x-4">
        @foreach (array_slice($badges, 0, 5) as $badge)
            <span class="recapp-pin-card recapp-pin-won">
                <x-recapp.badge-pin :badge="$badge" :size="96" live :spins="3" />
            </span>
        @endforeach
    </span>
    <span class="min-w-52 flex-1">
        <span class="block font-display text-lg font-extrabold">{{ count($badges) === 1 ? 'Nuovo badge sbloccato!' : 'Nuovi badge sbloccati!' }}</span>
        {{ implode(', ', array_map(static fn (array $badge): string => sprintf('%s (+%d pt)', $badge['name'], $badge['points']), $badges)) }}
    </span>
    <x-ui.button variant="secondary" :href="route('gamification.badges').'#'.$badges[0]['slug']">
        {{ count($badges) === 1 ? 'Guardalo da vicino' : 'Guardali da vicino' }}
    </x-ui.button>
</div>
