@extends('layouts.app')

@section('title', $studyPlan->title)

@section('content')
    <div class="grid gap-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="mb-1 font-bold text-brand">{{ $studyPlan->course->name }} ({{ $studyPlan->course->code }})</p>
                <h1 class="font-display text-3xl font-extrabold tracking-[-.045em] md:text-4xl">{{ $studyPlan->title }}</h1>
                @if ($studyPlan->description)
                    <p class="mt-2 max-w-3xl text-muted">{{ $studyPlan->description }}</p>
                @endif
            </div>

            <div class="flex flex-wrap gap-2">
                @can('clone', $studyPlan)
                    <form method="POST" action="{{ route('study-plans.clone', $studyPlan) }}">
                        @csrf
                        <x-ui.honeypot />
                        <x-ui.button type="submit" variant="secondary">
                            Importa nella mia area
                        </x-ui.button>
                    </form>
                @endcan

                @can('delete', $studyPlan)
                    <form method="POST" action="{{ route('study-plans.destroy', $studyPlan) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="secondary">
                            Elimina piano
                        </x-ui.button>
                    </form>
                @endcan
            </div>
        </div>

        <x-ui.panel class="flex flex-wrap items-center gap-x-5 gap-y-2 p-4 text-muted">
            <span class="font-bold text-ink">Autore: {{ $studyPlan->author?->name ?? 'Studente RecApp' }}</span>
            <x-ui.pill>{{ $studyPlan->spaced_retrieval_enabled ? 'Spaced Retrieval attivo' : 'Modalità lineare' }}</x-ui.pill>
            <span>{{ $studyPlan->items->count() }} passaggi</span>
            @if ($progress->average_quiz_score !== null)
                <span>Media quiz: <strong class="text-ink">{{ number_format($progress->average_quiz_score, 1, ',', '.') }}%</strong></span>
            @endif
        </x-ui.panel>

        <div class="grid items-start gap-4 xl:grid-cols-[290px_minmax(0,1fr)]">
            <aside class="rounded-2xl border border-line bg-white p-4">
                <h2 class="mb-2 font-display text-lg font-extrabold">Indice dei contenuti</h2>
                <div class="mb-2 flex justify-between gap-2 text-muted">
                    <span>Completamento</span>
                    <strong class="text-brand">{{ number_format($progress->completion_percentage, 0) }}%</strong>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface">
                    <div class="h-full rounded-full bg-brand" style="width: {{ min(100, round($progress->completion_percentage)) }}%"></div>
                </div>

                <ol class="mt-4 grid gap-1.5">
                    @foreach ($studyPlan->items as $item)
                        @php
                            $state = $statesByItem->get($item->id);
                            $isLocked = $state === null || $state->isLocked();
                            $isCompleted = $state !== null && $state->isCompleted();
                            $isCurrent = $activeItem !== null && $activeItem->id === $item->id;
                        @endphp
                        <li>
                            @if ($isLocked)
                                <div class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2 text-left text-muted opacity-60">
                                    <x-ui.icon name="lock-keyhole" :size="17" class="shrink-0" />
                                    <span class="min-w-0 break-words">
                                        <strong class="block">{{ $item->position }}. {{ $item->title ?? $item->material?->title }}</strong>
                                        <span class="block text-xs">Bloccato</span>
                                    </span>
                                </div>
                            @else
                                <a
                                    href="{{ route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $item->id]) }}"
                                    class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2 text-left {{ $isCurrent ? 'bg-[#eeecff] text-brand' : 'text-ink hover:bg-surface' }}"
                                    @if ($isCurrent) aria-current="step" @endif
                                >
                                    @if ($isCompleted)
                                        <x-ui.icon name="check" :size="17" class="shrink-0 text-emerald-600" />
                                    @else
                                        <x-ui.icon name="file-text" :size="17" class="shrink-0" />
                                    @endif
                                    <span class="min-w-0 break-words">
                                        <strong class="block">{{ $item->position }}. {{ $item->title ?? $item->material?->title }}</strong>
                                        <span class="block text-xs text-muted">
                                            {{ $isCompleted ? 'Completato' : 'Disponibile' }}
                                            @if ($state?->next_review_date)
                                                &middot; Ripasso {{ $state->next_review_date->format('d/m') }}
                                            @endif
                                        </span>
                                    </span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </aside>

            <section class="min-w-0 rounded-2xl border border-line bg-white p-5">
                @if ($activeItem === null)
                    <x-ui.empty title="Nessun contenuto nel piano" description="Questo piano di studio non contiene ancora materiali." />
                @else
                    @php
                        $activeState = $statesByItem->get($activeItem->id);
                    @endphp
                    <div
                        x-data="{
                            pdfUrl: '',
                            loadingPdf: false,
                            pdfError: '',
                            currentPage: {{ (int) ($activeState?->last_page_viewed ?? 1) ?: 1 }},
                            async loadPdf() {
                                this.loadingPdf = true;
                                this.pdfError = '';
                                try {
                                    const res = await fetch('{{ route('study-plans.items.pdf-url', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}', {
                                        headers: { 'Accept': 'application/json' }
                                    });
                                    if (!res.ok) throw new Error('Impossibile caricare il documento.');
                                    const data = await res.json();
                                    this.pdfUrl = data.url;
                                } catch (e) {
                                    this.pdfError = e.message;
                                } finally {
                                    this.loadingPdf = false;
                                }
                            },
                            async savePage() {
                                await fetch('{{ route('study-plans.items.page', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                                    },
                                    body: JSON.stringify({ page: this.currentPage })
                                });
                            }
                        }"
                        class="grid gap-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="font-display text-xl font-extrabold">{{ $activeItem->position }}. {{ $activeItem->title ?? $activeItem->material?->title }}</h2>
                                <p class="text-xs text-muted">
                                    Materiale: {{ $activeItem->material?->title }} &middot; Ultima pagina salvata: {{ $activeState?->last_page_viewed ?? 0 }}
                                </p>
                            </div>
                            @if ($activeState?->isCompleted())
                                <x-ui.pill tone="teal">Completato</x-ui.pill>
                            @else
                                <x-ui.pill>In corso</x-ui.pill>
                            @endif
                        </div>

                        <div class="rounded-xl border border-line bg-surface p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <x-ui.button type="button" variant="secondary" x-on:click="loadPdf()">
                                    Apri documento PDF
                                </x-ui.button>

                                <div class="flex items-center gap-2">
                                    <label class="text-xs font-bold text-muted" for="pdf_page_input">Pagina raggiunta:</label>
                                    <input
                                        id="pdf_page_input"
                                        type="number"
                                        min="1"
                                        x-model.number="currentPage"
                                        class="min-h-10 w-24 rounded-lg border border-line bg-white px-2.5 py-1 text-sm"
                                    >
                                    <x-ui.button type="button" variant="secondary" x-on:click="savePage()">
                                        Salva pagina
                                    </x-ui.button>
                                </div>
                            </div>

                            <p x-show="pdfError" x-cloak role="alert" class="mt-3 text-sm text-red-700" x-text="pdfError"></p>

                            <template x-if="pdfUrl">
                                <iframe :src="pdfUrl" title="Visualizzatore PDF" class="mt-4 h-[520px] w-full rounded-lg border border-line bg-white"></iframe>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <form method="POST" action="{{ route('study-plans.items.complete', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}">
                                @csrf
                                <input type="hidden" name="page" x-bind:value="currentPage">
                                <x-ui.button type="submit" variant="primary">
                                    {{ $activeState?->isCompleted() ? 'File già completato' : 'Segna file come completato e sblocca successivo' }}
                                </x-ui.button>
                            </form>
                        </div>

                        @if ($activeItem->quiz !== null)
                            <div class="mt-2 rounded-xl border border-line bg-surface p-4">
                                <h3 class="font-display text-lg font-extrabold">{{ $activeItem->quiz->title }}</h3>
                                @if ($activeItem->quiz->description)
                                    <p class="mt-1 text-sm text-muted">{{ $activeItem->quiz->description }}</p>
                                @endif
                                <p class="mt-2 text-xs text-muted">
                                    {{ $activeItem->quiz->questions->count() }} domande disponibili per la verifica.
                                </p>
                            </div>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
