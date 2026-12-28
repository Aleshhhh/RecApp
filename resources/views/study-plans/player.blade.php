@extends('layouts.app')

@section('title', $studyPlan->title)

@section('content')
    <div class="grid gap-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="mb-1 font-bold text-brand">{{ $studyPlan->course->name }} ({{ $studyPlan->course->code }})</p>
                <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em] text-balance md:text-4xl">{{ $studyPlan->title }}</h1>
                @if ($studyPlan->description)
                    <p class="mt-2 max-w-3xl leading-relaxed text-muted text-pretty">{{ $studyPlan->description }}</p>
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

                @can('update', $studyPlan)
                    <div x-data="{ editPlan: @js($errors->hasAny(['title', 'description', 'spaced_retrieval_enabled', 'is_public'])) }">
                        <x-ui.button type="button" variant="secondary" x-on:click="editPlan = true">
                            Modifica piano
                        </x-ui.button>

                        <x-ui.modal title="Modifica piano" open-expr="editPlan" close-expr="editPlan = false">
                            <form method="POST" action="{{ route('study-plans.update', $studyPlan) }}" class="grid gap-4">
                                @csrf
                                @method('PATCH')
                                <x-ui.honeypot />

                                <x-ui.label title="Titolo del piano">
                                    <x-ui.input name="title" required maxlength="180" value="{{ old('title', $studyPlan->title) }}" />
                                    <x-ui.field-error name="title" />
                                </x-ui.label>

                                <x-ui.label title="Descrizione (facoltativa)">
                                    <x-ui.textarea name="description" rows="3" maxlength="2000">{{ old('description', $studyPlan->description) }}</x-ui.textarea>
                                    <x-ui.field-error name="description" />
                                </x-ui.label>

                                <div class="grid gap-1 rounded-xl bg-surface px-4 py-2">
                                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-bold text-ink">
                                        <input type="hidden" name="spaced_retrieval_enabled" value="0">
                                        <input type="checkbox" name="spaced_retrieval_enabled" value="1" @checked(old('spaced_retrieval_enabled', $studyPlan->spaced_retrieval_enabled))>
                                        <span>Attiva ripasso distribuito (Spaced Retrieval)</span>
                                    </label>
                                    <x-ui.field-error name="spaced_retrieval_enabled" />

                                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-bold text-ink">
                                        <input type="hidden" name="is_public" value="0">
                                        <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $studyPlan->is_public))>
                                        <span>Rendi pubblico e importabile dagli altri studenti del corso</span>
                                    </label>
                                    <x-ui.field-error name="is_public" />
                                </div>

                                <div class="flex flex-wrap justify-end gap-2">
                                    <x-ui.button type="button" variant="secondary" x-on:click="editPlan = false">Annulla</x-ui.button>
                                    <x-ui.button type="submit" variant="primary">Salva modifiche</x-ui.button>
                                </div>
                            </form>
                        </x-ui.modal>
                    </div>
                @endcan

                @can('delete', $studyPlan)
                    <div x-data="{ confirmDeletePlan: false }">
                        <x-ui.button type="button" variant="danger-subtle" x-on:click="confirmDeletePlan = true">
                            <x-ui.icon name="trash-2" :size="16" />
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

        <x-ui.panel class="flex flex-wrap items-center gap-x-5 gap-y-2 p-4 text-muted tabular-nums">
            <span class="font-bold text-ink">Autore: {{ $studyPlan->author?->name ?? 'Studente RecApp' }}</span>
            <x-ui.pill>{{ $studyPlan->spaced_retrieval_enabled ? 'Spaced Retrieval attivo' : 'Modalità lineare' }}</x-ui.pill>
            @if ($isArchived)
                <x-ui.pill tone="orange">Archiviato · Sola lettura</x-ui.pill>
            @endif
            <span>{{ $studyPlan->items->count() }} {{ $studyPlan->items->count() === 1 ? 'passaggio' : 'passaggi' }}</span>
            @if ($progress->average_quiz_score !== null)
                <span>Media quiz: <strong class="text-ink">{{ \Illuminate\Support\Number::percentage($progress->average_quiz_score, maxPrecision: 1, locale: 'it') }}</strong></span>
            @endif
        </x-ui.panel>

        @if ($isArchived)
            <div role="status" class="rounded-2xl border border-warning/40 bg-warning-soft/40 px-4 py-3 text-sm font-semibold text-warning">
                Questo insegnamento è archiviato in sola lettura storica: puoi consultare liberamente i materiali PDF e le domande, ma non è possibile salvare avanzamenti, inviare quiz o segnalazioni.
            </div>
        @endif

        @if ($openReports?->isNotEmpty())
            <x-ui.panel class="p-5">
                <h2 class="font-display text-lg font-extrabold">Segnalazioni aperte ({{ $openReports->count() }})</h2>
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($openReports as $report)
                        <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="font-bold text-ink">{{ $report->question->prompt }}</p>
                                <p class="text-sm text-ink">Motivo: {{ $report->reason }}</p>
                                @if ($report->details)
                                    <p class="text-sm text-muted">{{ $report->details }}</p>
                                @endif
                                <p class="text-xs text-muted tabular-nums">Segnalata il {{ $report->created_at?->timezone(config('app.timezone'))->format('d/m/Y') }}</p>
                            </div>
                            <form method="POST" action="{{ route('study-plans.reports.resolve', ['studyPlan' => $studyPlan, 'report' => $report]) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.honeypot />
                                <x-ui.button type="submit" variant="secondary">Segna come risolta</x-ui.button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </x-ui.panel>
        @endif

        <div class="grid items-start gap-4 xl:grid-cols-[290px_minmax(0,1fr)]">
            <aside class="rounded-2xl border border-line bg-panel p-4">
                <h2 class="mb-2 font-display text-lg font-extrabold">Indice dei contenuti</h2>
                <div class="mb-2 flex justify-between gap-2 text-muted tabular-nums">
                    <span>Completamento</span>
                    <strong class="text-brand">{{ number_format($progress->completion_percentage, 0) }}%</strong>
                </div>
                <x-ui.progress-bar
                    :value="(int) min(100, round($progress->completion_percentage))"
                    :label="'Avanzamento ' . $studyPlan->title"
                />

                <ol class="mt-4 grid gap-1.5">
                    @foreach ($studyPlan->items as $item)
                        @php
                            $state = $statesByItem->get($item->id);
                            $isLocked = ! $isArchived && ($state === null || $state->isLocked());
                            $isCompleted = $state !== null && $state->isCompleted();
                            $isCurrent = $activeItem !== null && $activeItem->id === $item->id;
                        @endphp
                        <li>
                            @if ($isLocked)
                                <div class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2 text-left text-muted">
                                    <x-ui.icon name="lock-keyhole" :size="17" class="shrink-0" />
                                    <span class="min-w-0">
                                        <strong class="block tabular-nums">{{ $item->position }}. {{ $item->title ?? $item->material?->title }}</strong>
                                        <span class="block text-xs">Bloccato</span>
                                    </span>
                                </div>
                            @else
                                <a
                                    href="{{ route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $item->id]) }}"
                                    class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2 text-left transition-colors {{ $isCurrent ? 'bg-brand-soft text-brand' : 'text-ink hover:bg-surface' }}"
                                    @if ($isCurrent) aria-current="step" @endif
                                >
                                    @if ($isCompleted)
                                        <x-ui.icon name="check" :size="17" class="shrink-0 text-success" />
                                    @else
                                        <x-ui.icon name="file-text" :size="17" class="shrink-0" />
                                    @endif
                                    <span class="min-w-0">
                                        <strong class="block tabular-nums">{{ $item->position }}. {{ $item->title ?? $item->material?->title }}</strong>
                                        <span class="block text-xs text-muted tabular-nums">
                                            {{ $isCompleted ? 'Completato' : 'Disponibile' }}
                                            @if ($state?->next_review_date && $studyPlan->spaced_retrieval_enabled && ! $isArchived)
                                                &middot;
                                                @if ($state->isReviewDue())
                                                    <strong class="text-warning">Ripasso da fare</strong>
                                                @else
                                                    Ripasso {{ $state->next_review_date->format('d/m') }}
                                                @endif
                                            @endif
                                        </span>
                                    </span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </aside>

            <section class="min-w-0 rounded-2xl border border-line bg-panel p-5">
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
                                <h2 class="font-display text-xl font-extrabold tabular-nums">{{ $activeItem->position }}. {{ $activeItem->title ?? $activeItem->material?->title }}</h2>
                                <p class="text-xs text-muted tabular-nums">
                                    Materiale: {{ $activeItem->material?->title }} &middot; Ultima pagina salvata: <span x-text="savedPage">{{ $activeState?->last_page_viewed ?? 0 }}</span>
                                </p>
                            </div>
                            @if ($activeCompleted)
                                <x-ui.pill tone="teal">Completato</x-ui.pill>
                            @else
                                <x-ui.pill>In corso</x-ui.pill>
                            @endif
                        </div>

                        <div class="rounded-xl bg-surface p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.button type="button" variant="secondary" x-on:click="loadPdf()" ::disabled="loadingPdf">
                                        <x-ui.icon name="file-text" :size="16" />
                                        <span x-text="loadingPdf ? 'Caricamento PDF…' : (pdfUrl ? 'Ricarica PDF' : (savedPage > 1 ? `Riprendi da pagina ${savedPage}` : 'Apri documento PDF'))">Apri documento PDF</span>
                                    </x-ui.button>
                                    <template x-if="pdfUrl">
                                        <a
                                            :href="pdfUrl"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-bold text-brand hover:bg-brand-soft"
                                        >
                                            Apri in nuova scheda
                                            <x-ui.icon name="arrow-right" :size="15" />
                                        </a>
                                    </template>
                                </div>

                                @if (! $isArchived)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <label class="text-xs font-bold text-muted" for="pdf_page_input">Pagina raggiunta:</label>
                                        <div class="w-24">
                                            <x-ui.input
                                                id="pdf_page_input"
                                                type="number"
                                                min="1"
                                                class="tabular-nums"
                                                x-model.number="currentPage"
                                            />
                                        </div>
                                        <x-ui.button type="button" variant="secondary" x-on:click="savePage()" ::disabled="savingPage">
                                            <span x-text="savingPage ? 'Salvataggio…' : 'Salva pagina'">Salva pagina</span>
                                        </x-ui.button>
                                        <span x-show="pageFeedback" x-cloak role="status" aria-live="polite" class="text-xs font-bold text-success" x-text="pageFeedback"></span>
                                    </div>
                                @endif
                            </div>

                            <p x-show="pdfError" x-cloak role="alert" class="mt-3 text-sm font-semibold text-danger" x-text="pdfError"></p>

                            <template x-if="pdfUrl">
                                <iframe :src="pdfUrl" title="Visualizzatore PDF" class="mt-4 h-[65dvh] min-h-[420px] w-full rounded-lg border border-line bg-panel"></iframe>
                            </template>
                        </div>

                        @if (! $isArchived)
                            <div class="flex flex-wrap items-center gap-3">
                                <form method="POST" action="{{ route('study-plans.items.complete', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}">
                                    @csrf
                                    <input type="hidden" name="page" x-bind:value="currentPage">
                                    <x-ui.button type="submit" variant="primary" :disabled="$activeCompleted">
                                        {{ match (true) { $activeCompleted => 'File già completato', $activeItem->is($studyPlan->items->last()) => 'Segna file come completato', default => 'Segna file come completato e sblocca il prossimo' } }}
                                    </x-ui.button>
                                </form>
                            </div>
                        @endif

                        @if ($activeItem->quiz !== null && $activeItem->quiz->questions->isNotEmpty())
                            <div class="mt-2 grid gap-4 border-t border-line pt-5">
                                <div>
                                    <h3 class="font-display text-lg font-extrabold">{{ $activeItem->quiz->title }}</h3>
                                    @if ($activeItem->quiz->description)
                                        <p class="mt-1 text-sm leading-relaxed text-muted text-pretty">{{ $activeItem->quiz->description }}</p>
                                    @endif
                                </div>

                                @if ($reviewedAttempt !== null)
                                    <section tabindex="-1" autofocus aria-labelledby="quiz-results-title" class="scroll-mt-24 rounded-xl border border-line p-4">
                                        <h4 id="quiz-results-title" class="font-display text-base font-extrabold tabular-nums">
                                            Risultato del tentativo: {{ $reviewedAttempt->correct_answers }}/{{ $reviewedAttempt->total_questions }} ({{ \Illuminate\Support\Number::percentage($reviewedAttempt->score_percentage, maxPrecision: 1, locale: 'it') }})
                                        </h4>
                                        <ol class="mt-2 divide-y divide-line text-sm">
                                            @foreach ($reviewedAttempt->answers ?? [] as $answer)
                                                @php($reviewed = $activeItem->quiz->questions->firstWhere('id', $answer['question_id']))
                                                <li class="grid gap-1 py-3">
                                                    <p class="font-bold text-ink">{{ $reviewed?->position }}. {{ $reviewed?->prompt }}</p>
                                                    <p class="flex items-center gap-1.5 font-bold {{ $answer['is_correct'] ? 'text-success' : 'text-danger' }}">
                                                        <x-ui.icon :name="$answer['is_correct'] ? 'check' : 'x'" :size="16" class="shrink-0" />
                                                        {{ $answer['is_correct'] ? 'Corretta' : 'Sbagliata' }}
                                                    </p>
                                                    <p><span class="text-muted">La tua risposta:</span> {{ $answer['submitted'] !== '' ? $answer['submitted'] : 'Nessuna risposta' }}</p>
                                                    @if (! $answer['is_correct'])
                                                        <p><span class="text-muted">Risposta corretta:</span> {{ $answer['correct_answer'] }}</p>
                                                    @endif
                                                    @if ($answer['explanation'])
                                                        <p><span class="text-muted">Spiegazione:</span> {{ $answer['explanation'] }}</p>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ol>
                                    </section>
                                @endif

                                <form method="POST" action="{{ route('study-plans.quiz.submit', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}" class="grid gap-4">
                                    @csrf
                                    <div class="divide-y divide-line rounded-xl bg-surface/70 px-4">
                                        @foreach ($activeItem->quiz->questions as $question)
                                            <div class="grid gap-2.5 py-4">
                                                @if ($question->isMultipleChoice() && $question->questionOptions->isNotEmpty())
                                                    <fieldset class="grid gap-1.5">
                                                        <legend class="mb-1.5 font-bold text-ink tabular-nums">{{ $question->position }}. {{ $question->prompt }}</legend>
                                                        @foreach ($question->questionOptions as $option)
                                                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl px-2.5 text-sm text-ink transition-colors hover:bg-panel">
                                                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->label }}" @disabled($isArchived) required>
                                                                <span>{{ $option->label }}</span>
                                                            </label>
                                                        @endforeach
                                                    </fieldset>
                                                @else
                                                    <div x-data="{ showReference: false, hasViewedReference: false }" class="grid gap-2.5">
                                                        <label class="font-bold text-ink tabular-nums" for="open_answer_{{ $question->id }}">
                                                            {{ $question->position }}. {{ $question->prompt }}
                                                        </label>
                                                        <x-ui.textarea
                                                            id="open_answer_{{ $question->id }}"
                                                            name="answers[{{ $question->id }}][response]"
                                                            rows="3"
                                                            :disabled="$isArchived"
                                                            required
                                                            placeholder="Scrivi la tua risposta prima di confrontarla con la soluzione…"
                                                        ></x-ui.textarea>
                                                        <input type="hidden" name="answers[{{ $question->id }}][self_verified_correct]" value="0">
                                                        <div class="flex flex-wrap items-center gap-3">
                                                            <button
                                                                type="button"
                                                                x-on:click="showReference = !showReference; if (showReference) hasViewedReference = true"
                                                                class="inline-flex min-h-11 items-center rounded-xl px-2.5 text-xs font-bold text-brand hover:bg-brand-soft hover:underline"
                                                                x-text="showReference ? 'Nascondi soluzione di riferimento' : 'Mostra soluzione di riferimento'"
                                                            >
                                                                Mostra soluzione di riferimento
                                                            </button>
                                                            @if (! $isArchived)
                                                                <span x-show="!hasViewedReference" class="text-xs text-muted">
                                                                    Confronta prima con la soluzione per abilitare l'auto-verifica.
                                                                </span>
                                                                <label x-show="hasViewedReference" x-cloak class="flex min-h-11 cursor-pointer items-center gap-2.5 text-xs font-bold text-ink">
                                                                    <input type="checkbox" name="answers[{{ $question->id }}][self_verified_correct]" value="1">
                                                                    <span>Auto-verifica: la mia risposta è corretta</span>
                                                                </label>
                                                            @endif
                                                        </div>
                                                        <p x-show="showReference" x-cloak class="rounded-lg bg-panel p-3 text-xs leading-relaxed text-muted">
                                                            <strong class="text-ink">Soluzione:</strong> {{ $question->correct_answer }}
                                                        </p>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    @if (! $isArchived)
                                        <div>
                                            <x-ui.button type="submit" variant="primary">
                                                Invia risposte quiz
                                            </x-ui.button>
                                        </div>
                                    @endif
                                </form>

                                @if (! $isArchived)
                                    <details class="group text-xs text-muted">
                                        <summary class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg font-bold text-muted transition-colors hover:text-brand">
                                            <x-ui.icon name="chevron-right" :size="15" class="transition-transform group-open:rotate-90" />
                                            Segnala un errore in una domanda
                                        </summary>
                                        <div class="mt-2 divide-y divide-line rounded-xl bg-surface/70 px-3">
                                            @foreach ($activeItem->quiz->questions as $question)
                                                <form method="POST" action="{{ route('study-plans.questions.report', ['studyPlan' => $studyPlan, 'question' => $question]) }}" class="flex flex-wrap items-center gap-2 py-2.5">
                                                    @csrf
                                                    <x-ui.honeypot />
                                                    <span class="font-bold text-ink tabular-nums">Domanda #{{ $question->position }}:</span>
                                                    <x-ui.input type="text" name="reason" required maxlength="120" aria-label="Motivo segnalazione domanda {{ $question->position }}" placeholder="Motivo (es. risposta errata)" class="flex-1 text-xs" />
                                                    <x-ui.button type="submit" variant="secondary">Segnala</x-ui.button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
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
                // PDF viewers of the browsers read the page to open from the fragment.
                this.pdfUrl = this.savedPage > 1 ? `${data.url}#page=${this.savedPage}` : data.url;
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
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error((res.status === 422 && data.message) || 'Impossibile salvare la pagina raggiunta.');
                }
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
