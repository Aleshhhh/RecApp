@extends('layouts.app')

@section('title', 'Piani di studio')

@section('content')
    <x-ui.title title="Piani di studio" description="I tuoi percorsi e quelli che i colleghi condividono nelle tue materie.">
        <x-slot:action>
            <x-ui.button :href="route('study-plans.create')">
                <x-ui.icon name="plus" :size="16" />
                Nuovo piano di studio
            </x-ui.button>
        </x-slot:action>
    </x-ui.title>

    @if ($plans->isEmpty())
        <x-ui.empty title="Nessun piano di studio" description="Crea il primo percorso, oppure aggiungi una materia per vedere i piani dei colleghi.">
            <x-slot:action>
                <div class="flex flex-wrap justify-center gap-2">
                    <x-ui.button :href="route('study-plans.create')">Crea piano di studio</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('materials.subjects')">Esplora le materie</x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.empty>
    @else
        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($plans as $plan)
                @php
                    $progress = $plan->progresses->first();
                    $percent = (int) round($progress->completion_percentage ?? 0);
                    $isMine = $plan->author_id === auth()->id();
                @endphp
                <li class="flex flex-col justify-between gap-4 rounded-2xl border border-line bg-panel p-5">
                    <div class="min-w-0">
                        <div class="mb-2 flex flex-wrap items-center gap-1.5">
                            <x-ui.pill>{{ $plan->course->name ?? 'Insegnamento' }}</x-ui.pill>
                            @if (! $plan->is_public)
                                <x-ui.pill tone="neutral">Privato</x-ui.pill>
                            @endif
                            @if ($plan->course?->isArchived())
                                <x-ui.pill tone="orange">Archiviato</x-ui.pill>
                            @endif
                        </div>
                        <h2 class="font-display text-lg leading-snug font-extrabold tracking-[-.02em] break-words text-ink">{{ $plan->title }}</h2>
                        <p class="mt-1 text-xs text-muted tabular-nums">
                            {{ $isMine ? 'Creato da te' : 'Di '.($plan->author->name ?? 'Studente RecApp') }}
                            &middot; {{ trans_choice(':count passaggio|:count passaggi', (int) $plan->getAttribute('items_count')) }}
                        </p>
                    </div>

                    <div class="grid gap-3">
                        @if ($progress !== null)
                            <div class="flex items-center gap-3">
                                <x-ui.progress-bar :value="$percent" :label="'Avanzamento '.$plan->title" class="flex-1" />
                                <span class="min-w-10 text-right font-bold text-brand tabular-nums">{{ $percent }}%</span>
                            </div>
                        @endif
                        <x-ui.button :href="route('study-plans.show', $plan)" :variant="$percent > 0 && $percent < 100 ? 'primary' : 'secondary'">
                            {{ match (true) { $percent === 0 => 'Inizia', $percent < 100 => 'Continua', default => 'Rivedi' } }}
                        </x-ui.button>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-5">{{ $plans->links() }}</div>
    @endif
@endsection
