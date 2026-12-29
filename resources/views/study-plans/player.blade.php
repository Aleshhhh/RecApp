@extends('layouts.app')

@section('title', $studyPlan->title)

@section('content')
    <div class="grid gap-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex min-w-0 flex-[1_1_24rem] items-start gap-4">
                <x-recapp.course-tile :id="$studyPlan->course_id" :name="$studyPlan->course->name" class="recapp-cover-tile-large mt-1 max-sm:hidden" />
                <div class="min-w-0">
                    <a href="{{ route('materials.subject', $studyPlan->course) }}" class="relative mb-1 inline-block font-bold text-brand after:absolute after:-inset-x-1 after:-inset-y-3 hover:underline">{{ $studyPlan->course->name }} ({{ $studyPlan->course->code }})</a>
                    <h1 class="font-display text-3xl leading-[1.1] font-extrabold tracking-[-0.035em] md:text-4xl">{{ $studyPlan->title }}</h1>
                    @if ($studyPlan->description)
                        <p class="mt-2 max-w-3xl leading-relaxed text-muted">{{ $studyPlan->description }}</p>
                    @endif
                    <p class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-muted tabular-nums">
                        <span class="flex items-center gap-1.5">
                            <x-ui.avatar :name="$studyPlan->author?->name ?? 'Studente RecApp'" size="size-6 text-[10px]" aria-hidden="true" />
                            {{ $studyPlan->author?->name ?? 'Studente RecApp' }}
                        </span>
                        <span>{{ $studyPlan->items->count() }} {{ $studyPlan->items->count() === 1 ? 'passaggio' : 'passaggi' }}</span>
                        <span>{{ $studyPlan->spaced_retrieval_enabled ? 'Spaced Retrieval attivo' : 'Senza ripassi programmati' }}</span>
                        @if ($progress->average_quiz_score !== null)
                            <span>Media quiz <strong class="text-ink">{{ str_replace('.', ',', (string) round($progress->average_quiz_score, 1)) }}%</strong></span>
                        @endif
                        @if ($isArchived)
                            <x-ui.pill tone="orange">Archiviato · Sola lettura</x-ui.pill>
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-recapp.tutorial video="plan-player" />

                <x-ui.button :href="route('study-plans.reviews.index', $studyPlan)" variant="secondary">
                    <x-ui.icon name="star" :size="15" />
                    Recensioni
                </x-ui.button>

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
                                <p class="text-sm leading-relaxed text-muted">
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

        @if ($isArchived)
            <x-ui.notice tone="warning" icon="lock-keyhole">
                Questo insegnamento è archiviato in sola lettura storica: puoi consultare liberamente i materiali PDF e le domande, ma non è possibile salvare avanzamenti, inviare quiz o segnalazioni.
            </x-ui.notice>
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
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button variant="soft" :href="route('study-plans.questions.edit', ['studyPlan' => $studyPlan, 'question' => $report->question])">
                                    <x-ui.icon name="pencil" :size="16" />
                                    Correggi la domanda
                                </x-ui.button>
                                <form method="POST" action="{{ route('study-plans.reports.resolve', ['studyPlan' => $studyPlan, 'report' => $report]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.honeypot />
                                    <x-ui.button type="submit" variant="secondary">Segna come risolta</x-ui.button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-ui.panel>
        @endif

        @if (session('plan_completed'))
            @php
                $firstReview = $studyPlan->spaced_retrieval_enabled
                    ? $statesByItem->whereNotNull('next_review_date')->sortBy('next_review_date')->first()
                    : null;
            @endphp
            <x-ui.panel class="recapp-enter flex flex-wrap items-center justify-between gap-x-6 gap-y-4 p-5">
                <div class="min-w-0 flex-[1_1_20rem]">
                    <h2 class="font-display text-lg font-extrabold tracking-[-.025em]">E adesso?</h2>
                    <p class="mt-1 text-pretty text-muted">
                        {{ match (true) {
                            $firstReview === null => 'Guarda la tua posizione tra i colleghi, oppure scegli un altro percorso.',
                            $firstReview->isReviewDue() => 'Hai già un ripasso da fare: lo trovi nella dashboard.',
                            default => 'Il primo ripasso è il '.$firstReview->next_review_date->isoFormat('D MMMM').': quel giorno lo trovi nella dashboard.',
                        } }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @can('create', [\App\Models\StudyPlanReview::class, $studyPlan])
                        <x-ui.button :href="route('study-plans.reviews.index', $studyPlan)">Lascia una recensione</x-ui.button>
                    @endcan
                    <x-ui.button variant="secondary" :href="route('gamification.leaderboard.study-plan', $studyPlan)">Classifica del piano</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('study-plans.index')">Altri piani</x-ui.button>
                </div>
            </x-ui.panel>
        @endif

        <div class="grid items-start gap-4 xl:grid-cols-[290px_minmax(0,1fr)]">
            <aside x-data="{ indexOpen: false }" class="rounded-2xl border border-line bg-panel p-4 sm:p-5">
                <div class="relative flex items-center justify-between gap-3">
                    <h2 class="font-display text-lg font-extrabold tracking-[-.025em]">
                        <button
                            type="button"
                            class="after:absolute after:-inset-3 xl:pointer-events-none xl:after:hidden"
                            x-on:click="indexOpen = ! indexOpen"
                            :aria-expanded="indexOpen.toString()"
                            aria-controls="plan-index"
                        >Indice dei contenuti</button>
                    </h2>
                    <span class="flex items-center gap-2">
                        <strong class="tabular-nums">{{ number_format($progress->completion_percentage, 0) }}%</strong>
                        <x-ui.icon name="chevron-down" :size="17" class="text-muted transition-transform xl:hidden" ::class="indexOpen && 'rotate-180'" />
                    </span>
                </div>
                <x-ui.progress-bar
                    :value="(int) min(100, round($progress->completion_percentage))"
                    :steps="$studyPlan->items->count()"
                    :label="'Avanzamento ' . $studyPlan->title"
                    :course="$studyPlan->course_id"
                    class="mt-2.5"
                />

                <ol id="plan-index" class="recapp-path mt-4 max-xl:hidden" :class="{ 'max-xl:hidden': ! indexOpen }">
                    @foreach ($studyPlan->items as $item)
                        @php
                            $state = $statesByItem->get($item->id);
                            $isLocked = ! $isArchived && ($state === null || $state->isLocked());
                            $isCompleted = $state !== null && $state->isCompleted();
                            $isCurrent = $activeItem !== null && $activeItem->id === $item->id;
                            $marker = match (true) {
                                $isCurrent => 'bg-brand text-white dark:bg-indigo-600',
                                $isCompleted => 'bg-success-soft text-success',
                                default => 'bg-surface text-muted ring-1 ring-line ring-inset',
                            };
                        @endphp
                        <li @class(['is-done' => $isCompleted])>
                            <{{ $isLocked ? 'div' : 'a' }}
                                @if (! $isLocked) href="{{ route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $item->id]) }}" @endif
                                @if ($isCurrent) aria-current="step" @endif
                                class="flex min-h-11 items-start gap-3 rounded-xl px-2 py-2 text-left {{ $isLocked ? 'text-muted' : 'recapp-row' }} {{ $isCurrent ? 'bg-brand-soft' : '' }}"
                            >
                                <span class="relative z-1 grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold tabular-nums {{ $marker }}">
                                    @if ($isCompleted && ! $isCurrent)
                                        <x-ui.icon name="check" :size="15" :stroke-width="2.6" />
                                    @elseif ($isLocked)
                                        <x-ui.icon name="lock-keyhole" :size="14" />
                                    @else
                                        {{ $item->position }}
                                    @endif
                                </span>
                                <span class="min-w-0 flex-1 pt-1">
                                    <strong class="block leading-snug text-pretty {{ $isCurrent ? 'text-brand-ink' : '' }}"><span class="sr-only">{{ $item->position }}. </span>{{ $item->title ?? $item->material?->title }}</strong>
                                    <span class="mt-0.5 block text-xs text-muted tabular-nums">
                                        {{ match (true) { $isLocked => 'Bloccato', $isCompleted => 'Completato', default => 'Da completare' } }}@if (! $isLocked && $state?->next_review_date && $studyPlan->spaced_retrieval_enabled && ! $isArchived),
                                            @if ($state->isReviewDue())
                                                <strong class="text-warning">Ripasso da fare</strong>
                                            @else
                                                ripasso il {{ $state->next_review_date->isoFormat('D MMM') }}
                                            @endif
                                        @elseif ($isCompleted && ! $isArchived && $state->consecutive_quiz_passes === 0 && $item->quiz?->questions->isNotEmpty()),
                                            <strong class="text-warning">Quiz da fare</strong>
                                        @endif
                                    </span>
                                </span>
                            </{{ $isLocked ? 'div' : 'a' }}>
                        </li>
                    @endforeach
                </ol>
                @unless (session('plan_completed'))
                <a
                    href="{{ route('gamification.leaderboard.study-plan', $studyPlan) }}"
                    class="recapp-row mt-2 flex min-h-11 items-center gap-3 rounded-xl px-3 font-bold text-brand max-xl:hidden"
                    :class="{ 'max-xl:hidden': ! indexOpen }"
                >
                    <x-ui.icon name="trophy" :size="17" />
                    Classifica del piano
                </a>
                @endunless
            </aside>

            <section class="min-w-0 rounded-2xl border border-line bg-panel p-4 sm:p-6">
                @if ($activeItem === null)
                    <x-ui.empty icon="layers-3" title="Nessun contenuto nel piano" description="Questo piano di studio non contiene ancora materiali." />
                @else
                    @php
                        $activeState = $statesByItem->get($activeItem->id);
                        $activeCompleted = (bool) $activeState?->isCompleted();
                        $justPassed = ! $isArchived && $reviewedAttempt?->passed === true;
                        $quizLocked = ! $isArchived && ! $activeCompleted;
                        // Before the pages were counted any number could be saved.
                        $savedPage = $pageCount > 0 ? min($pageCount, (int) $activeState?->last_page_viewed) : (int) $activeState?->last_page_viewed;
                    @endphp
                    <div
                        x-data="studyPlanPlayer({
                            pdfUrlEndpoint: @js(route('study-plans.items.pdf-url', ['studyPlan' => $studyPlan, 'item' => $activeItem])),
                            savePageEndpoint: @js(route('study-plans.items.page', ['studyPlan' => $studyPlan, 'item' => $activeItem])),
                            initialPage: {{ $savedPage ?: 1 }},
                            initialSavedPage: {{ $savedPage }},
                            pageCount: {{ $pageCount }},
                        })"
                        class="grid gap-5"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-[1_1_18rem]">
                                <h2 class="font-display text-2xl leading-tight font-extrabold tracking-[-.03em] tabular-nums">{{ $activeItem->position }}. {{ $activeItem->title ?? $activeItem->material?->title }}</h2>
                                <p class="mt-1 text-xs text-muted tabular-nums">
                                    @if ($activeItem->title !== null && $activeItem->title !== $activeItem->material?->title)
                                        Materiale: {{ $activeItem->material?->title }} &middot;
                                    @endif
                                    Ultima pagina salvata: <span x-text="savedPage">{{ $savedPage }}</span>{{ $pageCount > 0 ? " di {$pageCount}" : '' }}
                                </p>
                            </div>
                            @if ($activeCompleted)
                                <x-ui.pill tone="teal"><x-ui.icon name="check" :size="13" /> Completato</x-ui.pill>
                            @else
                                <x-ui.pill>In corso</x-ui.pill>
                            @endif
                        </div>

                        <div class="rounded-xl bg-surface p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <x-recapp.file-sheet :format="$activeItem->material?->storedFile?->format" />
                                    @php
                                        $pdfPage = route('study-plans.items.pdf-url', ['studyPlan' => $studyPlan, 'item' => $activeItem]);
                                    @endphp
                                    {{-- Inside a page iPhones show only the first page of a PDF, Android none: there it opens in a tab of its own. --}}
                                    <x-ui.button :href="$pdfPage" target="_blank" class="pointer-fine:hidden">
                                        <x-ui.icon name="book-open" :size="16" />
                                        Apri documento PDF
                                        <span class="sr-only">in una nuova scheda</span>
                                    </x-ui.button>
                                    <x-ui.button type="button" x-on:click="loadPdf()" ::disabled="loadingPdf" class="pointer-coarse:hidden">
                                        <x-ui.icon name="book-open" :size="16" />
                                        <span x-text="loadingPdf ? 'Caricamento PDF…' : (pdfUrl ? 'Ricarica PDF' : (savedPage > 1 ? `Riprendi da pagina ${savedPage}` : 'Apri documento PDF'))">Apri documento PDF</span>
                                    </x-ui.button>
                                    <template x-if="pdfUrl">
                                        <x-ui.button variant="subtle" :href="$pdfPage" ::href="`{{ $pdfPage }}${savedPage > 1 ? `#page=${savedPage}` : ''}`" target="_blank">
                                            Apri in nuova scheda
                                            <x-ui.icon name="arrow-right" :size="15" />
                                        </x-ui.button>
                                    </template>
                                </div>

                                @if (! $isArchived)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <label class="font-semibold text-muted" for="pdf_page_input">Sei a pagina</label>
                                        <div class="w-20 max-sm:w-18">
                                            <x-ui.input
                                                id="pdf_page_input"
                                                type="number"
                                                inputmode="numeric"
                                                min="1"
                                                :max="$pageCount > 0 ? $pageCount : null"
                                                :aria-describedby="$pageCount > 0 ? 'pdf_page_count' : null"
                                                class="tabular-nums"
                                                x-model.number="currentPage"
                                            />
                                        </div>
                                        @if ($pageCount > 0)
                                            <span id="pdf_page_count" class="font-semibold text-muted tabular-nums">di {{ $pageCount }}</span>
                                        @endif
                                        <x-ui.button type="button" variant="secondary" x-on:click="savePage()" ::disabled="savingPage">
                                            <span x-text="savingPage ? 'Salvataggio…' : 'Salva pagina'">Salva pagina</span>
                                        </x-ui.button>
                                        <span x-show="pageFeedback" x-cloak role="status" aria-live="polite" class="text-xs font-bold text-success" x-text="pageFeedback"></span>
                                    </div>
                                @endif
                            </div>

                            <p x-show="pdfError" x-cloak role="alert" class="mt-3 text-sm font-semibold text-danger" x-text="pdfError"></p>

                            <template x-if="pdfUrl">
                                <iframe :src="pdfUrl" title="Visualizzatore PDF" class="recapp-enter mt-4 h-[65dvh] min-h-[420px] w-full rounded-lg border border-line bg-panel"></iframe>
                            </template>
                        </div>

                        @if (! $isArchived && ! $justPassed && ! ($activeCompleted && $activeItem->is($studyPlan->items->last())))
                            <x-recapp.next-step :plan="$studyPlan" :item="$activeItem" :completed="$activeCompleted" :page-count="$pageCount" />
                        @endif

                        @if ($activeItem->quiz !== null && $activeItem->quiz->questions->isNotEmpty())
                            <div id="quiz" class="mt-1 grid scroll-mt-20 gap-6 border-t border-line pt-6">
                                <div>
                                    <h3 class="font-display text-xl font-extrabold tracking-[-.03em]">{{ $activeItem->quiz->title }}</h3>
                                    @if ($activeItem->quiz->description)
                                        <p class="mt-1 text-sm leading-relaxed text-muted">{{ $activeItem->quiz->description }}</p>
                                    @endif
                                </div>

                                @if ($reviewedAttempt !== null)
                                    <section tabindex="-1" autofocus aria-labelledby="quiz-results-title" class="scroll-mt-24 overflow-clip rounded-xl border {{ $reviewedAttempt->passed ? 'border-success/35' : 'border-danger/35' }}">
                                        <div class="flex flex-wrap items-center gap-x-5 gap-y-3 p-4 sm:p-5 {{ $reviewedAttempt->passed ? 'bg-success-soft text-success' : 'bg-danger-soft text-danger' }}">
                                            <span aria-hidden="true" class="recapp-mark font-display text-2xl font-extrabold tracking-[-.03em]">
                                                <svg viewBox="0 0 116 68"><path pathLength="1" d="M76 7C46 1 9 10 6 33c-3 21 27 30 55 29 29-1 51-13 49-32C108 11 74 3 42 12" /></svg>
                                                {{ (int) round($reviewedAttempt->score_percentage) }}%
                                            </span>
                                            <div class="min-w-0 flex-[1_1_16rem]">
                                                <h4 id="quiz-results-title" class="font-display text-lg font-extrabold tracking-[-.02em] tabular-nums">
                                                    Risultato del tentativo: {{ $reviewedAttempt->correct_answers }} su {{ $reviewedAttempt->total_questions }} ({{ str_replace('.', ',', (string) round($reviewedAttempt->score_percentage, 1)) }}%)
                                                </h4>
                                                <p class="mt-0.5 font-semibold tabular-nums">
                                                    {{ $reviewedAttempt->passed ? 'Quiz superato.' : 'Quiz da ripetere: rileggi le spiegazioni e riprova.' }}
                                                    @if ($justPassed && $studyPlan->spaced_retrieval_enabled && $activeState?->next_review_date)
                                                        Prossimo ripasso il {{ $activeState->next_review_date->isoFormat('D MMMM') }}.
                                                    @endif
                                                </p>
                                            </div>
                                            <span aria-hidden="true" class="flex flex-wrap gap-1">
                                                @foreach ($reviewedAttempt->answers ?? [] as $answer)
                                                    <span class="grid size-7 place-items-center rounded-full bg-panel {{ $answer['is_correct'] ? 'text-success' : 'text-danger' }}">
                                                        <x-ui.icon :name="$answer['is_correct'] ? 'check' : 'x'" :size="15" :stroke-width="2.8" />
                                                    </span>
                                                @endforeach
                                            </span>
                                        </div>
                                        <ol class="divide-y divide-line px-4">
                                            @foreach ($reviewedAttempt->answers ?? [] as $answer)
                                                @php($reviewed = $activeItem->quiz->questions->firstWhere('id', $answer['question_id']))
                                                <li class="grid gap-1 py-3.5">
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
                                        @if ($justPassed)
                                            {{-- In sight while the answers are read; on phones above the tab bar. --}}
                                            <div class="sticky bottom-0 border-t border-line bg-panel px-4 py-3 max-md:bottom-[calc(3.5rem+1px+env(safe-area-inset-bottom))]">
                                                <x-recapp.next-step :plan="$studyPlan" :item="$activeItem" :completed="$activeCompleted" :review="$nextReview" variant="primary" />
                                            </div>
                                        @endif
                                    </section>
                                @endif

                                @if ($justPassed)
                                    <details class="group/again">
                                        <summary class="recapp-row mb-4 flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl px-3 font-display text-lg font-extrabold tracking-[-.02em] [&::-webkit-details-marker]:hidden">
                                            Rifai il quiz
                                            <x-ui.icon name="chevron-down" :size="17" class="text-muted transition-transform group-open/again:rotate-180" />
                                        </summary>
                                @elseif ($reviewedAttempt !== null && ! $isArchived)
                                    <h4 class="font-display text-lg font-extrabold tracking-[-.02em]">Riprova il quiz</h4>
                                @endif

                                @if ($quizLocked)
                                    <x-ui.notice icon="lock-keyhole">Il quiz si apre quando completi il file: leggilo fino all’ultima pagina, poi premi «Segna file come completato».</x-ui.notice>
                                @else
                                <form method="POST" action="{{ route('study-plans.quiz.submit', ['studyPlan' => $studyPlan, 'item' => $activeItem]) }}" class="grid gap-4">
                                    @csrf
                                    <div class="grid gap-7">
                                        @foreach ($activeItem->quiz->questions as $question)
                                            <div class="grid gap-2.5">
                                                @if ($question->isMultipleChoice() && $question->questionOptions->isNotEmpty())
                                                    <fieldset>
                                                        <legend class="mb-2.5 text-base font-bold text-pretty text-ink tabular-nums">{{ $question->position }}. {{ $question->prompt }}</legend>
                                                        {{-- Short answers fit in two columns. --}}
                                                        <div class="grid gap-2 {{ $question->questionOptions->max(static fn ($option): int => mb_strlen($option->label)) <= 42 ? 'sm:grid-cols-2' : '' }}">
                                                            @foreach ($question->questionOptions as $option)
                                                                <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-line px-3.5 py-2 transition-[background-color,border-color,scale] duration-160 ease-out hover:border-brand/50 motion-safe:active:scale-[0.985] has-checked:border-brand has-checked:bg-brand-soft has-checked:font-semibold has-disabled:cursor-default has-disabled:hover:border-line">
                                                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->label }}" @checked(old("answers.{$question->id}") === $option->label) @disabled($isArchived) required>
                                                                    <span class="min-w-0">{{ $option->label }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </fieldset>
                                                @else
                                                    <div x-data="{ showReference: false, hasViewedReference: @js(old("answers.{$question->id}.self_verified_correct") === '1') }" class="grid gap-2.5">
                                                        <label class="text-base font-bold text-pretty text-ink tabular-nums" for="open_answer_{{ $question->id }}">
                                                            {{ $question->position }}. {{ $question->prompt }}
                                                        </label>
                                                        <x-ui.textarea
                                                            id="open_answer_{{ $question->id }}"
                                                            name="answers[{{ $question->id }}][response]"
                                                            rows="3"
                                                            :disabled="$isArchived"
                                                            required
                                                            placeholder="Scrivi la tua risposta prima di confrontarla con la soluzione…"
                                                        >{{ old("answers.{$question->id}.response") }}</x-ui.textarea>
                                                        <input type="hidden" name="answers[{{ $question->id }}][self_verified_correct]" value="0">
                                                        <div class="flex flex-wrap items-center gap-3">
                                                            <x-ui.button
                                                                type="button"
                                                                variant="soft"
                                                                ::aria-expanded="showReference.toString()"
                                                                x-on:click="showReference = !showReference; if (showReference) hasViewedReference = true"
                                                                x-text="showReference ? 'Nascondi soluzione di riferimento' : 'Mostra soluzione di riferimento'"
                                                            >
                                                                Mostra soluzione di riferimento
                                                            </x-ui.button>
                                                            @if (! $isArchived)
                                                                <span x-show="!hasViewedReference" class="text-xs text-muted">
                                                                    Confronta prima con la soluzione per abilitare l'auto-verifica.
                                                                </span>
                                                                <label x-show="hasViewedReference" x-cloak class="flex min-h-11 cursor-pointer items-center gap-2.5 text-xs font-bold text-ink">
                                                                    <input type="checkbox" name="answers[{{ $question->id }}][self_verified_correct]" value="1" @checked(old("answers.{$question->id}.self_verified_correct") === '1')>
                                                                    <span>Auto-verifica: la mia risposta è corretta</span>
                                                                </label>
                                                            @endif
                                                        </div>
                                                        <p x-show="showReference" x-cloak class="recapp-enter rounded-xl bg-surface p-3 leading-relaxed text-muted">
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
                                @endif
                                @if ($justPassed)
                                    </details>
                                @endif

                                {{-- Who wrote the plan corrects its questions at any time, the others report the ones they see. --}}
                                @if (! $isArchived && ! ($quizLocked && $openReports === null))
                                    <details class="group text-xs text-muted">
                                        <summary class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg font-bold text-muted transition-colors hover:text-brand">
                                            <x-ui.icon name="chevron-right" :size="15" class="transition-[rotate] duration-160 ease-out group-open:rotate-90" />
                                            {{ $openReports === null ? 'Segnala un errore in una domanda' : 'Correggi una domanda' }}
                                        </summary>
                                        <div class="mt-2 divide-y divide-line rounded-xl bg-surface/70 px-3">
                                            @foreach ($activeItem->quiz->questions as $question)
                                                @if ($openReports !== null)
                                                    <a href="{{ route('study-plans.questions.edit', ['studyPlan' => $studyPlan, 'question' => $question]) }}" class="group/fix flex min-h-11 items-center gap-2 py-2.5 text-ink hover:text-brand">
                                                        <span class="min-w-0 flex-1 truncate"><strong class="tabular-nums">{{ $question->position }}.</strong> {{ $question->prompt }}</span>
                                                        <x-ui.icon name="pencil" :size="15" class="shrink-0 text-muted group-hover/fix:text-brand" />
                                                    </a>
                                                    @continue
                                                @endif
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
    window.Alpine.data('studyPlanPlayer', ({ pdfUrlEndpoint, savePageEndpoint, initialPage, initialSavedPage, pageCount }) => ({
        pdfUrl: '',
        loadingPdf: false,
        savingPage: false,
        pdfError: '',
        currentPage: initialPage,
        savedPage: initialSavedPage,
        pageFeedback: '',
        get atLastPage() {
            return pageCount === 0 || this.currentPage === pageCount;
        },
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
