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
                    <x-ui.input name="q" type="search" value="{{ $search }}" placeholder="Titolo o contenuto della domanda..." />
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

        {{-- Sezione Quesiti irrisolti --}}
        @if ($unresolvedThreads->isNotEmpty() && $activeFilter !== 'closed' && $activeFilter !== 'resolved')
            @php
                $hasMultipleUnresolved = $unresolvedThreads->count() > 1;
            @endphp
            <section aria-label="Quesiti irrisolti" class="overflow-hidden rounded-lg border border-info-border bg-info-soft/45">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-info-border/70 px-5 py-3.5">
                    <div class="flex items-center gap-2.5">
                        <x-ui.icon name="circle-help" :size="18" class="shrink-0 text-info" />
                        <div>
                            <h2 class="font-display text-base font-bold text-ink">Quesiti irrisolti</h2>
                            <p class="text-xs text-muted">Discussioni aperte che attendono ancora una risposta segnata come soluzione.</p>
                        </div>
                    </div>
                    <a href="{{ route('community.index', array_filter(['course' => $selectedCourseId, 'filter' => 'unresolved'])) }}" class="inline-flex min-h-10 items-center gap-1.5 text-xs font-semibold text-info hover:underline">
                        Vedi tutti
                        <x-ui.icon name="arrow-right" :size="14" />
                    </a>
                </div>

                <div class="grid grid-cols-[minmax(0,1fr)] divide-y divide-info-border/60 {{ $hasMultipleUnresolved ? 'md:grid-cols-2 md:divide-x md:divide-y-0' : '' }}">
                    @foreach ($unresolvedThreads as $unresolved)
                        <article class="flex min-w-0 items-center justify-between gap-4 px-5 py-3.5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('community.show', $unresolved) }}" class="block truncate font-display text-sm font-bold text-ink hover:text-brand">
                                    {{ $unresolved->title }}
                                </a>
                                <p class="mt-0.5 truncate text-xs font-medium text-info">
                                    <span class="font-mono font-semibold">{{ $unresolved->course?->code }}</span> &middot; {{ $unresolved->course?->name }}
                                </p>
                                <p class="mt-0.5 break-words text-xs text-muted tabular-nums">
                                    {{ $unresolved->author?->name ?? 'Utente eliminato' }}
                                    &middot; {{ (int) ($unresolved->getAttribute('replies_count') ?? 0) }} {{ ((int) ($unresolved->getAttribute('replies_count') ?? 0)) === 1 ? 'risposta' : 'risposte' }}
                                    &middot; <span class="font-mono">{{ $unresolved->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                </p>
                            </div>
                            <a href="{{ route('community.show', $unresolved) }}" class="inline-flex min-h-10 shrink-0 items-center rounded-md border border-info-border bg-panel px-3.5 text-xs font-semibold text-info transition-colors hover:bg-info-soft">
                                Rispondi
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Elenco discussioni --}}
        <section aria-label="Elenco discussioni">
            @if ($threads->isNotEmpty())
                <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                    @foreach ($threads as $thread)
                        @php
                            $isResolved = $thread->correctReply !== null;
                            $repliesCount = (int) ($thread->getAttribute('replies_count') ?? 0);
                        @endphp
                        <article class="px-5 py-4 transition-colors duration-150 hover:bg-surface/60">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <h2 class="font-display text-base leading-snug font-bold text-ink text-balance">
                                        <a href="{{ route('community.show', $thread) }}" class="hover:text-brand">
                                            {{ $thread->title }}
                                        </a>
                                    </h2>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                        <x-ui.pill tone="info" class="font-mono">{{ $thread->course?->code }}</x-ui.pill>
                                        <span class="text-xs font-medium text-muted">{{ $thread->course?->name }}</span>

                                        @if ($thread->isClosed())
                                            <x-ui.pill tone="neutral">Chiusa</x-ui.pill>
                                        @elseif ($isResolved)
                                            <x-ui.pill tone="success">
                                                <x-ui.icon name="check" :size="12" />
                                                Risolta
                                            </x-ui.pill>
                                        @else
                                            <x-ui.pill tone="info">Aperta</x-ui.pill>
                                        @endif

                                        @if ($thread->storedFile !== null)
                                            <x-ui.pill tone="neutral">
                                                <x-ui.icon name="paperclip" :size="12" />
                                                Allegato
                                            </x-ui.pill>
                                        @endif
                                    </div>
                                    <p class="mt-2 line-clamp-2 max-w-[75ch] text-sm leading-relaxed text-muted text-pretty">
                                        {{ \Illuminate\Support\Str::limit($thread->body, 180) }}
                                    </p>

                                    @if ($thread->tags->isNotEmpty())
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($thread->tags as $tag)
                                                <span class="rounded border border-line bg-surface px-2 py-0.5 font-mono text-[11px] font-medium text-muted">#{{ $tag->name }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted tabular-nums sm:shrink-0 sm:flex-col sm:items-end sm:gap-1 sm:text-right">
                                    <span class="font-mono font-semibold text-ink">{{ $repliesCount }} {{ $repliesCount === 1 ? 'risposta' : 'risposte' }}</span>
                                    <span class="font-mono">{{ $thread->views_count }} visualizzazioni</span>
                                    <span>{{ $thread->author?->name ?? 'Utente eliminato' }}</span>
                                    <span class="font-mono">{{ $thread->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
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
