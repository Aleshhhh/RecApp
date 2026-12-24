@extends('layouts.app')

@section('title', 'Community')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="Community Q&A" description="Confrontati con i colleghi dei tuoi corsi, consulta i quesiti irrisolti e condividi soluzioni utili.">
            <x-slot:action>
                <x-ui.button variant="primary" :href="route('community.create', array_filter(['course' => $selectedCourseId]))">
                    <x-ui.icon name="plus" :size="15" />
                    Nuova discussione
                </x-ui.button>
            </x-slot:action>
        </x-ui.title>

        <div class="rounded-lg border border-line bg-surface p-3.5">
            <form method="GET" action="{{ route('community.index') }}" class="grid gap-3 md:grid-cols-[1fr_220px_190px_auto] md:items-end">
                <x-ui.label title="Cerca nelle discussioni">
                    <x-ui.input name="q" type="search" value="{{ $search }}" placeholder="Titolo o contenuto della domanda..." />
                </x-ui.label>

                <x-ui.label title="Insegnamento">
                    <x-ui.select name="course">
                        <option value="">Tutti i tuoi corsi</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected($selectedCourseId === $course->id)>
                                {{ $course->code }} — {{ $course->name }}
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
                        <x-ui.button variant="secondary" :href="route('community.index')">Azzera</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        @if ($unresolvedThreads->isNotEmpty() && $activeFilter !== 'closed' && $activeFilter !== 'resolved')
            @php
                $hasMultipleUnresolved = $unresolvedThreads->count() > 1;
            @endphp
            <section aria-label="Quesiti irrisolti" class="overflow-hidden rounded-lg border border-line bg-panel">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface px-4 py-3 sm:px-5">
                    <div class="flex items-center gap-2">
                        <span class="size-2 shrink-0 rounded-full bg-accent" aria-hidden="true"></span>
                        <h2 class="text-sm font-semibold text-ink">Quesiti irrisolti</h2>
                    </div>
                    <a href="{{ route('community.index', array_filter(['course' => $selectedCourseId, 'filter' => 'unresolved'])) }}" class="text-xs font-medium text-accent hover:underline">
                        Vedi tutti
                    </a>
                </div>

                <div class="grid grid-cols-[minmax(0,1fr)] divide-y divide-line {{ $hasMultipleUnresolved ? 'md:grid-cols-2 md:divide-x md:divide-y-0' : '' }}">
                    @foreach ($unresolvedThreads as $unresolved)
                        <article class="flex min-w-0 items-center justify-between gap-4 px-4 py-3.5 sm:px-5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('community.show', $unresolved) }}" class="block truncate text-sm font-semibold text-ink hover:text-accent hover:underline">
                                    {{ $unresolved->title }}
                                </a>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-muted tabular-nums">
                                    <span class="font-mono font-medium text-ink">{{ $unresolved->course?->code }}</span>
                                    <span>{{ $unresolved->course?->name }}</span>
                                    <span>{{ $unresolved->author?->name ?? 'Utente eliminato' }}</span>
                                    <span>{{ (int) ($unresolved->getAttribute('replies_count') ?? 0) }} {{ ((int) ($unresolved->getAttribute('replies_count') ?? 0)) === 1 ? 'risposta' : 'risposte' }}</span>
                                </div>
                            </div>
                            <x-ui.button variant="secondary" :href="route('community.show', $unresolved)" class="shrink-0">
                                Rispondi
                            </x-ui.button>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-label="Elenco discussioni">
            @if ($threads->isNotEmpty())
                <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                    @foreach ($threads as $thread)
                        @php
                            $isResolved = $thread->correctReply !== null;
                            $repliesCount = (int) ($thread->getAttribute('replies_count') ?? 0);
                        @endphp
                        <article class="px-4 py-4 transition-colors duration-120 hover:bg-surface sm:px-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-sm font-semibold text-ink">
                                            <a href="{{ route('community.show', $thread) }}" class="hover:text-accent hover:underline">
                                                {{ $thread->title }}
                                            </a>
                                        </h2>
                                        @if ($thread->isClosed())
                                            <x-ui.pill tone="neutral">Chiusa</x-ui.pill>
                                        @elseif ($isResolved)
                                            <x-ui.pill tone="success">Risolta</x-ui.pill>
                                        @else
                                            <x-ui.pill tone="info">Aperta</x-ui.pill>
                                        @endif

                                        @if ($thread->storedFile !== null)
                                            <x-ui.pill tone="neutral">Allegato</x-ui.pill>
                                        @endif
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-muted">
                                        <span class="font-mono font-medium text-ink">{{ $thread->course?->code }}</span>
                                        <span>{{ $thread->course?->name }}</span>
                                    </div>
                                    <p class="mt-1.5 line-clamp-2 max-w-[74ch] text-[13px] leading-relaxed text-muted text-pretty">
                                        {{ \Illuminate\Support\Str::limit($thread->body, 180) }}
                                    </p>

                                    @if ($thread->tags->isNotEmpty())
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @foreach ($thread->tags as $tag)
                                                <span class="rounded border border-line bg-surface px-1.5 py-0.5 font-mono text-[11px] text-muted">#{{ $tag->name }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted tabular-nums sm:shrink-0 sm:flex-col sm:items-end sm:gap-0.5 sm:text-right">
                                    <span class="font-medium text-ink">{{ $repliesCount }} {{ $repliesCount === 1 ? 'risposta' : 'risposte' }}</span>
                                    <span>{{ $thread->views_count }} visualizzazioni</span>
                                    <span>{{ $thread->author?->name ?? 'Utente eliminato' }}</span>
                                    <span class="font-mono text-[11px]">{{ $thread->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-ui.empty title="Nessuna discussione trovata" description="Non ci sono ancora discussioni corrispondenti ai filtri selezionati.">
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
