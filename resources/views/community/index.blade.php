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
            <section aria-label="Quesiti irrisolti" class="rounded-2xl border border-warning/40 bg-warning-soft/40 p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-9 place-items-center rounded-xl bg-warning-soft text-warning">
                            <x-ui.icon name="circle-help" :size="18" />
                        </span>
                        <div>
                            <h2 class="font-display text-lg font-extrabold text-ink">Quesiti irrisolti</h2>
                            <p class="text-xs text-muted">Discussioni aperte che attendono ancora una risposta segnata come soluzione.</p>
                        </div>
                    </div>
                    <a href="{{ route('community.index', array_filter(['course' => $selectedCourseId, 'filter' => 'unresolved'])) }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-bold text-warning hover:underline">
                        Vedi tutti
                        <x-ui.icon name="arrow-right" :size="14" />
                    </a>
                </div>

                <div class="grid grid-cols-[minmax(0,1fr)] gap-3 md:grid-cols-2">
                    @foreach ($unresolvedThreads as $unresolved)
                        <article class="flex min-w-0 items-start justify-between gap-3 rounded-xl bg-panel p-3.5 shadow-xs">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-warning">
                                    {{ $unresolved->course?->code }} · {{ $unresolved->course?->name }}
                                </p>
                                <a href="{{ route('community.show', $unresolved) }}" class="mt-0.5 block truncate font-display text-[15px] leading-snug font-extrabold text-ink hover:text-brand">
                                    {{ $unresolved->title }}
                                </a>
                                <p class="mt-1 break-words text-xs text-muted tabular-nums">
                                    {{ $unresolved->author?->name ?? 'Utente eliminato' }}
                                    &middot; {{ (int) ($unresolved->getAttribute('replies_count') ?? 0) }} {{ (int) ($unresolved->getAttribute('replies_count') ?? 0) === 1 ? 'risposta' : 'risposte' }}
                                    &middot; {{ $unresolved->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <a href="{{ route('community.show', $unresolved) }}" class="inline-flex min-h-11 shrink-0 items-center rounded-xl bg-warning-soft px-3.5 text-xs font-bold text-warning transition-opacity hover:opacity-90">
                                Rispondi
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Elenco discussioni --}}
        <section aria-label="Elenco discussioni" class="space-y-3">
            @forelse ($threads as $thread)
                @php
                    $isResolved = $thread->correctReply !== null;
                    $repliesCount = (int) ($thread->getAttribute('replies_count') ?? 0);
                @endphp
                <article class="rounded-2xl border border-line bg-panel p-4 transition-colors hover:border-brand/50 sm:p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <x-ui.pill>{{ $thread->course?->code }} · {{ $thread->course?->name }}</x-ui.pill>

                                @if ($thread->isClosed())
                                    <span class="inline-flex items-center rounded-full bg-surface px-2.5 py-1 text-xs font-bold text-muted">
                                        Chiusa
                                    </span>
                                @elseif ($isResolved)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-2.5 py-1 text-xs font-bold text-success">
                                        <x-ui.icon name="check" :size="13" />
                                        Risolta
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-info-soft px-2.5 py-1 text-xs font-bold text-info">
                                        Aperta
                                    </span>
                                @endif

                                @if ($thread->storedFile !== null)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-surface px-2.5 py-1 text-xs font-semibold text-muted">
                                        <x-ui.icon name="paperclip" :size="13" />
                                        Allegato
                                    </span>
                                @endif
                            </div>

                            <h2 class="font-display text-lg leading-snug font-extrabold tracking-[-0.02em] text-ink text-balance">
                                <a href="{{ route('community.show', $thread) }}" class="inline-block py-1 hover:text-brand">
                                    {{ $thread->title }}
                                </a>
                            </h2>
                            <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-muted text-pretty">
                                {{ \Illuminate\Support\Str::limit($thread->body, 180) }}
                            </p>

                            @if ($thread->tags->isNotEmpty())
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach ($thread->tags as $tag)
                                        <span class="rounded-md bg-surface px-2 py-0.5 text-xs font-semibold text-muted">#{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted tabular-nums sm:shrink-0 sm:flex-col sm:items-end sm:gap-1 sm:text-right">
                            <span class="font-bold text-ink">{{ $repliesCount }} {{ $repliesCount === 1 ? 'risposta' : 'risposte' }}</span>
                            <span>{{ $thread->views_count }} {{ $thread->views_count === 1 ? 'visualizzazione' : 'visualizzazioni' }}</span>
                            <span>{{ $thread->author?->name ?? 'Utente eliminato' }}</span>
                            <span>{{ $thread->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>
                </article>
            @empty
                <x-ui.empty title="Nessuna discussione trovata" description="Non ci sono ancora discussioni corrispondenti ai filtri selezionati.">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="route('community.create')">Apri la prima discussione</x-ui.button>
                    </x-slot:action>
                </x-ui.empty>
            @endforelse
        </section>

        @if ($threads->hasPages())
            <div class="pt-2">
                {{ $threads->links() }}
            </div>
        @endif
    </div>
@endsection
