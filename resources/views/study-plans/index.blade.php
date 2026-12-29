@extends('layouts.app')

@section('title', 'Piani di studio')

@section('content')
    <div x-data="{ uploadOpen: @js($errors->any()) }">
        <x-ui.title icon="layers-3" :tone="4" video="plans" title="Piani di studio" description="I tuoi percorsi e quelli che i colleghi condividono nelle tue materie.">
            <x-slot:action>
                @if ($uploadableCourses->isNotEmpty())
                    <x-ui.button type="button" variant="secondary" x-on:click="uploadOpen = true">
                        <x-ui.icon name="upload" :size="16" />
                        Carica materiale
                    </x-ui.button>
                @endif
                <x-ui.button data-tour="new-plan" :href="route('study-plans.create')">
                    <x-ui.icon name="plus" :size="16" />
                    Nuovo piano di studio
                </x-ui.button>
            </x-slot:action>
        </x-ui.title>

        @if ($uploadableCourses->isNotEmpty())
            <x-ui.modal title="Carica un nuovo materiale didattico" open-expr="uploadOpen" close-expr="uploadOpen = false">
                <x-recapp.material-form :courses="$uploadableCourses" from="study-plans" cancel="uploadOpen = false" />
            </x-ui.modal>
        @endif

        @if ($plans->isEmpty())
            <x-ui.empty icon="layers-3" title="Nessun piano di studio" description="Crea il primo percorso, oppure aggiungi una materia per vedere i piani dei colleghi.">
                <x-slot:action>
                    <div class="flex flex-wrap justify-center gap-2">
                        <x-ui.button :href="route('study-plans.create')">Crea piano di studio</x-ui.button>
                        <x-ui.button variant="secondary" :href="route('materials.subjects')">Esplora le materie</x-ui.button>
                    </div>
                </x-slot:action>
            </x-ui.empty>
        @else
            <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,19rem),1fr))] gap-3">
                @foreach ($plans as $plan)
                    @php
                        $progress = $plan->progresses->first();
                        $percent = (int) round($progress->completion_percentage ?? 0);
                        $isMine = $plan->author_id === auth()->id();
                    @endphp
                    <li class="flex flex-col justify-between gap-4 rounded-2xl border border-line bg-panel p-4 sm:p-5">
                        <div class="flex items-start gap-3.5">
                            <x-recapp.course-tile :id="$plan->course_id" :name="$plan->course->name ?? ''" />
                            <div class="min-w-0 flex-1">
                                <p class="text-xs text-muted">{{ $plan->course->name ?? 'Insegnamento' }}</p>
                                <h2 class="mt-0.5 font-display text-[17px] leading-snug font-extrabold tracking-[-.02em] text-ink">{{ $plan->title }}</h2>
                                <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted tabular-nums">
                                    {{ trans_choice(':count passaggio|:count passaggi', (int) $plan->getAttribute('items_count')) }}, {{ $isMine ? 'creato da te' : 'di '.($plan->author->name ?? 'Studente RecApp') }}
                                    @if (! $plan->is_public)
                                        <x-ui.pill tone="neutral"><x-ui.icon name="lock-keyhole" :size="12" /> Privato</x-ui.pill>
                                    @endif
                                    @if ($plan->course?->isArchived())
                                        <x-ui.pill tone="orange">Archiviato</x-ui.pill>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            @if ($progress !== null)
                                <x-ui.progress-bar :value="$percent" :steps="(int) $plan->getAttribute('items_count')" :label="'Avanzamento '.$plan->title" :course="$plan->course_id" class="flex-1" />
                                <span class="text-xs font-semibold text-muted tabular-nums">{{ $percent }}%</span>
                            @else
                                <span class="flex-1 text-xs text-muted">Non ancora iniziato</span>
                            @endif
                            <x-ui.button :href="route('study-plans.reviews.index', $plan)" variant="quiet" title="Recensioni del piano">
                                <x-ui.icon name="star" :size="15" />
                                <span class="sr-only">Recensioni {{ $plan->title }}</span>
                            </x-ui.button>
                            <x-ui.button :href="route('study-plans.show', $plan)" :variant="$percent < 100 ? 'soft' : 'quiet'" aria-label="{{ match (true) { $percent === 0 => 'Inizia', $percent < 100 => 'Continua', default => 'Rivedi' } }} {{ $plan->title }}">
                                {{ match (true) { $percent === 0 => 'Inizia', $percent < 100 => 'Continua', default => 'Rivedi' } }}
                            </x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-5">{{ $plans->links() }}</div>
        @endif
    </div>
@endsection
