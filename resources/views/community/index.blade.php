@extends('layouts.app')

@section('title', 'Community')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="Community Q&A" description="Confrontati con i colleghi dei tuoi corsi, consulta i quesiti irrisolti e condividi soluzioni utili.">
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('community.create', array_filter(['course' => $selectedCourseId]))">
                    <x-ui.icon name="plus" :size="16" />
                    Nuova discussione
                </x-ui.button>
            </x-slot:action>
        </x-ui.title>

        {{-- Filtri ricerca e stato --}}
        <x-ui.panel class="p-4">
            <form method="GET" action="{{ route('community.index') }}" class="grid gap-3 md:grid-cols-[1fr_220px_200px_auto] md:items-end">
                <x-ui.label title="Cerca nelle discussioni">
                    <x-ui.input name="q" type="search" value="{{ $search }}" placeholder="Titolo o contenuto della domanda…" />
                </x-ui.label>

                <x-ui.label title="Insegnamento">
                    <x-ui.select name="course">
                        <option value="">Tutti i tuoi corsi</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected($selectedCourseId === $course->id)>
                                {{ $course->code }} · {{ $course->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </x-ui.label>

                <x-ui.label title="Stato">
                    <x-ui.select name="filter">
                        <option value="all" @selected($activeFilter === 'all')>Tutte</option>
                        <option value="unresolved" @selected($activeFilter === 'unresolved')>Quesiti irrisolti</option>
                        <option value="resolved" @selected($activeFilter === 'resolved')>Risolte</option>
                        <option value="open" @selected($activeFilter === 'open')>Aperte</option>
                        <option value="closed" @selected($activeFilter === 'closed')>Chiuse</option>
                    </x-ui.select>
                </x-ui.label>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" variant="primary">Filtra</x-ui.button>
                    @if ($selectedCourseId !== null || $activeFilter !== 'all' || $search !== '')
                        <x-ui.button variant="secondary" :href="route('community.index')">Azzera filtri</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.panel>

        {{-- Quesiti irrisolti: solo in apertura, non sopra i risultati di una ricerca o di un filtro --}}
        @if ($unresolvedThreads->isNotEmpty() && $activeFilter === 'all' && $search === '' && $threads->onFirstPage())
            <section aria-label="Quesiti irrisolti" class="rounded-2xl border border-warning/35 bg-warning-soft/45">
                <div class="flex flex-wrap items-center justify-between gap-x-4 px-4 pt-3 pb-2 sm:px-5">
                    <h2 class="font-display text-lg font-extrabold tracking-[-.025em] text-ink">Quesiti irrisolti</h2>
                    <a href="{{ route('community.index', array_filter(['course' => $selectedCourseId, 'filter' => 'unresolved'])) }}" class="inline-flex min-h-11 items-center gap-1.5 font-bold text-warning hover:underline">
                        Vedi tutti
                        <x-ui.icon name="arrow-right" :size="14" />
                    </a>
                </div>

                <ul class="m-1.5 mt-0 grid grid-cols-[minmax(0,1fr)] rounded-xl bg-panel p-1.5 md:grid-cols-2">
                    @foreach ($unresolvedThreads as $unresolved)
                        @php
                            $repliesCount = (int) ($unresolved->getAttribute('replies_count') ?? 0);
                        @endphp
                        <li>
                            <a href="{{ route('community.show', $unresolved) }}" class="group flex items-center gap-3.5 rounded-lg p-2.5 transition-colors hover:bg-surface">
                                <x-recapp.course-tile :id="$unresolved->course_id" :name="$unresolved->course->name ?? ''" />
                                <span class="min-w-0 flex-1">
                                    <span class="line-clamp-2 leading-snug font-bold text-ink group-hover:text-brand">{{ $unresolved->title }}</span>
                                    <span class="mt-0.5 block text-xs text-muted tabular-nums">
                                        {{ $unresolved->course?->name }}, {{ $repliesCount === 0 ? 'ancora senza risposte' : trans_choice(':count risposta|:count risposte', $repliesCount) }}
                                    </span>
                                </span>
                                <span class="shrink-0 text-xs font-bold text-brand">{{ $unresolved->author_id === auth()->id() ? 'Apri' : 'Rispondi' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Elenco discussioni --}}
        <section aria-labelledby="threads-count" class="space-y-3">
            <h2 id="threads-count" class="font-display text-xl font-extrabold tracking-[-.035em] text-ink tabular-nums">
                {{ trans_choice(':count discussione|:count discussioni', $threads->total()) }}{{ $selectedCourseId !== null || $activeFilter !== 'all' || $search !== '' ? ' con questi filtri' : '' }}
            </h2>
            @if ($threads->isNotEmpty())
                <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
                    @foreach ($threads as $thread)
                        <x-recapp.thread-row :$thread />
                    @endforeach
                </ul>
            @else
                <x-ui.empty icon="messages-square" title="Nessuna discussione trovata" description="Non ci sono ancora discussioni corrispondenti ai filtri selezionati.">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="route('community.create')">Apri la prima discussione</x-ui.button>
                    </x-slot:action>
                </x-ui.empty>
            @endif
        </section>

        @if ($threads->hasPages())
            <div class="pt-2">
                {{ $threads->links() }}
            </div>
        @endif
    </div>
@endsection
