@extends('layouts.app')

@section('title', $studyPlan->title)

@section('content')
    <div class="grid gap-6">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-5">
            <div class="min-w-0">
                <h1 class="font-display text-2xl font-bold tracking-[-0.02em] text-balance text-ink sm:text-3xl">{{ $studyPlan->title }}</h1>
                @if ($studyPlan->description)
                    <p class="mt-1.5 max-w-[70ch] text-sm leading-relaxed text-muted text-pretty">{{ $studyPlan->description }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-muted tabular-nums">
                    <x-ui.pill tone="info" class="font-mono">{{ $studyPlan->course->code }}</x-ui.pill>
                    <span class="font-semibold text-ink">{{ $studyPlan->course->name }}</span>
                    <span>&middot; Autore: {{ $studyPlan->author?->name ?? 'Studente RecApp' }}</span>
                    <x-ui.pill :tone="$studyPlan->spaced_retrieval_enabled ? 'success' : 'neutral'">
                        {{ $studyPlan->spaced_retrieval_enabled ? 'Spaced Retrieval attivo' : 'Modalità lineare' }}
                    </x-ui.pill>
                    <span class="font-mono">{{ $studyPlan->items->count() }} passaggi</span>
                    @if ($progress->average_quiz_score !== null)
                        <span>Media quiz: <strong class="font-mono text-ink">{{ number_format($progress->average_quiz_score, 1, ',', '.') }}%</strong></span>
                    @endif
                </div>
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
                    <div x-data="{ confirmDeletePlan: false }">
                        <x-ui.button type="button" variant="danger" x-on:click="confirmDeletePlan = true">
                            Elimina piano
                        </x-ui.button>

                        <x-ui.modal
                            title="Elimina piano di studio"
                            open-expr="confirmDeletePlan"
                            close-expr="confirmDeletePlan = false"
                        >
                            <div class="grid gap-4">
                                <p class="text-sm leading-relaxed text-muted text-pretty">
                                    Stai per eliminare definitivamente il piano <strong class="text-ink">{{ $studyPlan->title }}</strong> e tutti i relativi quiz associati. I materiali didattici originali nel catalogo rimarranno intatti.
                                </p>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <x-ui.button type="button" variant="secondary" x-on:click="confirmDeletePlan = false">
                                        Annulla
                                    </x-ui.button>
                                    <form method="POST" action="{{ route('study-plans.destroy', $studyPlan) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.honeypot />
                                        <x-ui.button type="submit" variant="danger">
                                            Conferma eliminazione
                                        </x-ui.button>
                                    </form>
                                </div>
                            </div>
                        </x-ui.modal>
                    </div>
                @endcan
            </div>
        </div>

        <div class="grid items-start gap-5 xl:grid-cols-[296px_minmax(0,1fr)]">
            <aside class="overflow-hidden rounded-lg border border-line bg-panel">
                <div class="border-b border-line p-4">
                    <h2 class="mb-2 font-display text-base font-bold text-ink">Indice dei contenuti</h2>
                    <div class="mb-2 flex justify-between gap-2 text-xs text-muted tabular-nums">
                        <span>Completamento</span>
                        <strong class="font-mono font-semibold text-brand">{{ number_format($progress->completion_percentage, 0) }}%</strong>
                    </div>
                    <x-ui.progress-bar
                        :value="(int) min(100, round($progress->completion_percentage))"
                        :tone="$progress->completion_percentage >= 100 ? 'success' : 'brand'"
                        :label="'Avanzamento ' . $studyPlan->title"
                    />
                </div>

                <ol class="divide-y divide-line">
                    @foreach ($studyPlan->items as $item)
                        @php
                            $state = $statesByItem->get($item->id);
                            $isLocked = $state === null || $state->isLocked();
                            $isCompleted = $state !== null && $state->isCompleted();
                            $isCurrent = $activeItem !== null && $activeItem->id === $item->id;
                        @endphp
                        <li>
                            @if ($isLocked)
                                <div class="flex min-h-11 items-center gap-2.5 px-4 py-3 text-left text-muted opacity-65">
                                    <x-ui.icon name="lock-keyhole" :size="16" class="shrink-0" />
                                    <span class="min-w-0 break-words">
                                        <strong class="block text-sm font-semibold tabular-nums">{{ $item->position }}. {{ $item->title ?? $item->material?->title }}</strong>
                                        <span class="block text-xs">Bloccato</span>
                                    </span>
                                </div>
                            @else
                                <a
                                    href="{{ route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $item->id]) }}"
                                    class="flex min-h-11 items-center gap-2.5 px-4 py-3 text-left transition-colors duration-150 {{ $isCurrent ? 'bg-brand-soft text-brand' : 'text-ink hover:bg-surface' }}"
                                    @if ($isCurrent) aria-current="step" @endif
                                >
                                    @if ($isCompleted)
                                        <x-ui.icon name="check" :size="16" class="shrink-0 text-success" />
                                    @else
                                        <x-ui.icon name="file-text" :size="16" class="shrink-0" />
                                    @endif
                                    <span class="min-w-0 break-words">
                                        <strong class="block text-sm font-semibold tabular-nums">{{ $item->position }}. {{ $item->title ?? $item->material?->title }}</strong>
                                        <span class="block text-xs text-muted tabular-nums">
                                            {{ $isCompleted ? 'Completato' : 'Disponibile' }}
                                            @if ($state?->next_review_date)
                                                &middot; Ripasso <span class="font-mono">{{ $state->next_review_date->format('d/m') }}</span>
                                            @endif
                                        </span>
                                    </span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </aside>

            <section class="min-w-0 rounded-lg border border-line bg-panel p-5">
                @if ($activeItem === null)
                    <x-ui.empty title="Nessun contenuto nel piano" description="Questo piano di studio non contiene ancora materiali." />
                @else
                    @php
                        $activeState = $statesByItem->get($activeItem->id);
                        $activeCompleted = (bool) $activeState?->isCompleted();
                    @endphp
                    <div
                        x-data="studyPlanPlayer({
                            pdfUrlEndpoint: @js(route('study-plans.items.pdf-url', ['studyPlan' => $studyPlan, 'item' => $activeItem])),
                            savePageEndpoint: @js(route('study-plans.items.page', ['studyPlan' => $studyPlan, 'item' => $activeItem])),
                            initialPage: {{ (int) ($activeState?->last_page_viewed ?? 1) ?: 1 }},
                            initialSavedPage: {{ (int) ($activeState?->last_page_viewed ?? 0) }},
                        })"
                        class="grid gap-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="font-display text-lg font-bold text-ink tabular-nums">{{ $activeItem->position }}. {{ $activeItem->title ?? $activeItem->material?->title }}</h2>
                                <p class="text-xs text-muted tabular-nums">
                                    Materiale: {{ $activeItem->material?->title }} &middot; Ultima pagina salvata: <span class="font-mono" x-text="savedPage">{{ $activeState?->last_page_viewed ?? 0 }}</span>
                                </p>
                            </div>
                            @if ($activeCompleted)
                                <x-ui.pill tone="success">Completato</x-ui.pill>
                            @else
                                <x-ui.pill tone="brand">In corso</x-ui.pill>
                            @endif
                        </div>

                        <div class="rounded-md border border-line bg-surface p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.button type="button" variant="secondary" x-on:click="loadPdf()" ::disabled="loadingPdf">
                                        <x-ui.icon name="file-text" :size="16" />
                                        <span x-text="loadingPdf ? 'Caricamento PDF…' : (pdfUrl ? 'Ricarica PDF' : 'Apri documento PDF')">Apri documento PDF</span>
                                    </x-ui.button>
                                    <template x-if="pdfUrl">
                                        <a
                                            :href="pdfUrl"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-11 items-center gap-1.5 rounded-md px-3 text-sm font-semibold text-brand hover:bg-brand-soft"
                                        >
                                            Apri in nuova scheda
                                            <x-ui.icon name="arrow-right" :size="15" />
                                        </a>
                                    </template>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="text-xs font-semibold text-muted" for="pdf_page_input">Pagina raggiunta:</label>
                                    <div class="w-24">
                                        <x-ui.input
                                            id="pdf_page_input"
                                            type="number"
                                            min="1"
                                            class="font-mono tabular-nums"
                                            x-model.number="currentPage"
                                        />
                                    </div>
                                    <x-ui.button type="button" variant="secondary" x-on:click="savePage()" ::disabled="savingPage">
                                        <span x-text="savingPage ? 'Salvataggio…' : 'Salva pagina'">Salva pagina</span>
                                    </x-ui.button>
                                    <span x-show="pageFeedback" x-cloak role="status" aria-live="polite" class="text-xs font-semibold text-success" x-text="pageFeedback"></span>
                                </div>
                            </div>

                            <p x-show="pdfError" x-cloak role="alert" class="mt-3 text-xs font-semibold text-danger" x-text="pdfError"></p>

                            <template x-if="pdfUrl">
                                <iframe :src="pdfUrl" title="Visualizzatore PDF" class="mt-4 h-[65dvh] min-h-[420px] w-full rounded-md border border-line bg-panel"></iframe>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <form method="POST" action="{{ route('study-plans.items.complete', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}">
                                @csrf
                                <input type="hidden" name="page" x-bind:value="currentPage">
                                <x-ui.button type="submit" variant="primary" :disabled="$activeCompleted">
                                    {{ $activeCompleted ? 'File già completato' : 'Segna file come completato e sblocca successivo' }}
                                </x-ui.button>
                            </form>
                        </div>

                        @if ($activeItem->quiz !== null && $activeItem->quiz->questions->isNotEmpty())
                            <div class="mt-2 grid gap-4 border-t border-line pt-5">
                                <div>
                                    <h3 class="font-display text-lg font-bold text-ink">{{ $activeItem->quiz->title }}</h3>
                                    @if ($activeItem->quiz->description)
                                        <p class="mt-1 text-sm leading-relaxed text-muted text-pretty">{{ $activeItem->quiz->description }}</p>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('study-plans.quiz.submit', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}" class="grid gap-4">
                                    @csrf
                                    <div class="divide-y divide-line overflow-hidden rounded-md border border-line bg-surface/60 px-4">
                                        @foreach ($activeItem->quiz->questions as $question)
                                            <div class="grid gap-2.5 py-4">
                                                @if ($question->isMultipleChoice() && $question->questionOptions->isNotEmpty())
                                                    <fieldset class="grid gap-1.5">
                                                        <legend class="mb-1.5 font-semibold text-ink tabular-nums">{{ $question->position }}. {{ $question->prompt }}</legend>
                                                        @foreach ($question->questionOptions as $option)
                                                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-md px-2.5 text-sm text-ink transition-colors hover:bg-panel">
                                                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->label }}" class="size-4 shrink-0 accent-brand" required>
                                                                <span>{{ $option->label }}</span>
                                                            </label>
                                                        @endforeach
                                                    </fieldset>
                                                @else
                                                    <div x-data="{ showReference: false, hasViewedReference: false }" class="grid gap-2.5">
                                                        <label class="font-semibold text-ink tabular-nums" for="open_answer_{{ $question->id }}">
                                                            {{ $question->position }}. {{ $question->prompt }}
                                                        </label>
                                                        <x-ui.textarea
                                                            id="open_answer_{{ $question->id }}"
                                                            name="answers[{{ $question->id }}][response]"
                                                            rows="3"
                                                            required
                                                            placeholder="Scrivi la tua risposta prima di confrontarla con la soluzione..."
                                                        ></x-ui.textarea>
                                                        <input type="hidden" name="answers[{{ $question->id }}][self_verified_correct]" value="0">
                                                        <div class="flex flex-wrap items-center gap-3">
                                                            <button
                                                                type="button"
                                                                x-on:click="showReference = !showReference; if (showReference) hasViewedReference = true"
                                                                class="inline-flex min-h-10 items-center rounded-md px-2.5 text-xs font-semibold text-brand hover:bg-brand-soft hover:underline"
                                                                x-text="showReference ? 'Nascondi soluzione di riferimento' : 'Mostra soluzione di riferimento'"
                                                            >
                                                                Mostra soluzione di riferimento
                                                            </button>
                                                            <span x-show="!hasViewedReference" class="text-xs text-muted">
                                                                Confronta prima con la soluzione per abilitare l'auto-verifica.
                                                            </span>
                                                            <label x-show="hasViewedReference" x-cloak class="flex min-h-10 cursor-pointer items-center gap-2.5 text-xs font-semibold text-ink">
                                                                <input type="checkbox" name="answers[{{ $question->id }}][self_verified_correct]" value="1" class="size-4 shrink-0 accent-brand">
                                                                <span>Auto-verifica: la mia risposta è corretta</span>
                                                            </label>
                                                        </div>
                                                        <p x-show="showReference" x-cloak class="rounded-md border border-line bg-panel p-3 text-xs leading-relaxed text-muted">
                                                            <strong class="text-ink">Soluzione:</strong> {{ $question->correct_answer }}
                                                        </p>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <div>
                                        <x-ui.button type="submit" variant="primary">
                                            Invia risposte quiz
                                        </x-ui.button>
                                    </div>
                                </form>

                                <details class="text-xs text-muted">
                                    <summary class="inline-flex min-h-10 cursor-pointer items-center font-semibold text-ink">Segnala un errore in una domanda</summary>
                                    <div class="mt-2 divide-y divide-line overflow-hidden rounded-md border border-line bg-surface/60 px-3">
                                        @foreach ($activeItem->quiz->questions as $question)
                                            <form method="POST" action="{{ route('study-plans.questions.report', ['studyPlan' => $studyPlan, 'question' => $question]) }}" class="flex flex-wrap items-center gap-2 py-2.5">
                                                @csrf
                                                <x-ui.honeypot />
                                                <span class="font-mono font-semibold text-ink tabular-nums">Domanda #{{ $question->position }}:</span>
                                                <x-ui.input type="text" name="reason" required maxlength="120" aria-label="Motivo segnalazione domanda {{ $question->position }}" placeholder="Motivo (es. risposta errata)" class="flex-1 text-xs" />
                                                <x-ui.button type="submit" variant="secondary">Segnala</x-ui.button>
                                            </form>
                                        @endforeach
                                    </div>
                                </details>
                            </div>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('studyPlanPlayer', ({ pdfUrlEndpoint, savePageEndpoint, initialPage, initialSavedPage }) => ({
        pdfUrl: '',
        loadingPdf: false,
        savingPage: false,
        pdfError: '',
        currentPage: initialPage,
        savedPage: initialSavedPage,
        pageFeedback: '',
        async loadPdf() {
            this.loadingPdf = true;
            this.pdfError = '';
            try {
                const res = await fetch(pdfUrlEndpoint, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) {
                    throw new Error('Impossibile caricare il documento.');
                }
                const data = await res.json();
                this.pdfUrl = data.url;
            } catch (error) {
                this.pdfError = error.message;
            } finally {
                this.loadingPdf = false;
            }
        },
        async savePage() {
            this.savingPage = true;
            this.pageFeedback = '';
            this.pdfError = '';
            try {
                const res = await fetch(savePageEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': window.RecAppSecurity.getCsrfToken(),
                    },
                    body: JSON.stringify({ page: this.currentPage }),
                });
                if (!res.ok) {
                    throw new Error('Impossibile salvare la pagina raggiunta.');
                }
                const data = await res.json();
                this.savedPage = Number(data.last_page_viewed ?? this.currentPage);
                this.currentPage = this.savedPage || this.currentPage;
                this.pageFeedback = `Pagina ${this.savedPage} salvata`;
            } catch (error) {
                this.pdfError = error.message || 'Impossibile salvare la pagina raggiunta.';
            } finally {
                this.savingPage = false;
            }
        },
    }));
});
@endscript
