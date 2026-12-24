@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-8">
        {{-- Intestazione studente e contesto accademico --}}
        <header class="flex flex-wrap items-end justify-between gap-5">
            <div class="min-w-0">
                <h1 class="font-display text-3xl font-bold tracking-[-0.03em] text-balance text-ink sm:text-[2.15rem]">
                    Ciao, {{ $firstName }}!
                </h1>
                <p class="mt-2 max-w-[64ch] text-[15px] text-pretty text-muted">
                    @if ($summary['due_reviews_count'] > 0)
                        Oggi hai <strong class="font-semibold text-warning tabular-nums">{{ $summary['due_reviews_count'] }}</strong> {{ $summary['due_reviews_count'] === 1 ? 'ripasso Spaced Retrieval in scadenza' : 'ripassi Spaced Retrieval in scadenza' }}.
                    @elseif ($inProgressPlans !== [])
                        Riprendi il tuo percorso di studio attivo e consolida i risultati dei quiz.
                    @else
                        Pronto per una nuova sessione di studio? Crea o avvia un piano di studio dai tuoi corsi.
                    @endif
                </p>

                <div class="mt-3.5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-muted">
                    <span class="inline-flex items-center gap-1.5 text-ink">
                        <x-ui.icon name="graduation-cap" :size="15" class="text-brand" />
                        <span>Politecnico di Bari</span>
                    </span>
                    @if ($degreeProgram !== null)
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="book-open" :size="14" class="text-muted" />
                            <span>{{ $degreeProgram->name }} ({{ $degreeProgram->code }})</span>
                        </span>
                    @endif
                    @if ($profile?->enrollment_year)
                        <span class="inline-flex items-center gap-1.5 tabular-nums">
                            <x-ui.icon name="calendar-days" :size="14" class="text-muted" />
                            <span>Immatricolazione {{ $profile->enrollment_year }}/{{ substr((string) ($profile->enrollment_year + 1), -2) }}</span>
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <x-ui.button variant="primary" :href="route('study-plans.create')">
                    <x-ui.icon name="layers-3" :size="16" />
                    Crea piano di studio
                </x-ui.button>
                <x-ui.button variant="secondary" :href="route('materials.subjects')">
                    <x-ui.icon name="book-open" :size="16" />
                    Esplora le materie
                </x-ui.button>
            </div>
        </header>

        {{-- Fascia di sintesi studio (4 indicatori essenziali + accesso rapido) --}}
        <section aria-label="Indicatori di apprendimento" class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
            <a href="{{ route('identity.profile') }}" class="group flex min-w-0 flex-col justify-between gap-3 rounded-xl border border-line bg-surface p-4 transition-colors duration-150 hover:border-brand/40 hover:bg-brand-soft/45 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-medium text-muted">Punti accumulati</span>
                    <span class="shrink-0 whitespace-nowrap rounded-full bg-brand-soft px-2 py-0.5 text-[11px] font-semibold text-brand tabular-nums">
                        Streak {{ $summary['current_streak'] }}g
                    </span>
                </div>
                <span class="font-display text-2xl font-bold tracking-tight text-ink tabular-nums group-hover:text-brand sm:text-[1.75rem]">
                    {{ number_format($summary['total_points'], 0, ',', '.') }}
                </span>
            </a>

            <a href="#continua-a-studiare" class="group flex min-w-0 flex-col justify-between gap-3 rounded-xl border border-line bg-surface p-4 transition-colors duration-150 hover:border-brand/40 hover:bg-brand-soft/45 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted">PDF completati</span>
                    <x-ui.icon name="file-text" :size="15" class="shrink-0 text-muted group-hover:text-brand" />
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                    <span class="font-display text-2xl font-bold tracking-tight text-ink tabular-nums group-hover:text-brand sm:text-[1.75rem]">
                        {{ $summary['completed_files_count'] }}
                    </span>
                    <span class="text-xs text-muted tabular-nums">
                        {{ $summary['active_plans_count'] }} {{ $summary['active_plans_count'] === 1 ? 'piano' : 'piani' }} ({{ $summary['completed_plans_count'] }} {{ $summary['completed_plans_count'] === 1 ? 'concluso' : 'conclusi' }})
                    </span>
                </div>
            </a>

            <a href="#andamento-quiz" class="group flex min-w-0 flex-col justify-between gap-3 rounded-xl border border-line bg-surface p-4 transition-colors duration-150 hover:border-success/40 hover:bg-success-soft/45 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-medium text-muted">Quiz superati</span>
                    @if ($summary['overall_quiz_average'] !== null)
                        <span class="shrink-0 whitespace-nowrap rounded-full bg-success-soft px-2 py-0.5 text-[11px] font-semibold text-success tabular-nums">
                            Media {{ number_format($summary['overall_quiz_average'], 0) }}%
                        </span>
                    @endif
                </div>
                <span class="font-display text-2xl font-bold tracking-tight text-success tabular-nums sm:text-[1.75rem]">
                    {{ $summary['passed_quizzes_count'] }}
                </span>
            </a>

            <a
                href="{{ $summary['due_reviews_count'] > 0 ? '#ripassi-in-scadenza' : route('gamification.leaderboard') }}"
                class="group flex flex-col justify-between gap-3 rounded-xl border p-4 transition-colors duration-150 sm:p-5 {{ $summary['due_reviews_count'] > 0 ? 'border-warning-border bg-warning-surface hover:bg-warning-soft/75' : 'border-line bg-surface hover:border-brand/40 hover:bg-brand-soft/45' }}"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium {{ $summary['due_reviews_count'] > 0 ? 'text-warning' : 'text-muted' }}">
                        {{ $summary['due_reviews_count'] > 0 ? 'Ripassi in scadenza' : 'Posizione classifica' }}
                    </span>
                    <x-ui.icon :name="$summary['due_reviews_count'] > 0 ? 'clock-3' : 'trophy'" :size="15" :class="$summary['due_reviews_count'] > 0 ? 'text-warning' : 'text-muted group-hover:text-brand'" />
                </div>
                <span class="font-display text-2xl font-bold tracking-tight tabular-nums sm:text-[1.75rem] {{ $summary['due_reviews_count'] > 0 ? 'text-warning' : 'text-ink group-hover:text-brand' }}">
                    @if ($summary['due_reviews_count'] > 0)
                        {{ $summary['due_reviews_count'] }}
                    @else
                        #{{ $summary['leaderboard_rank'] }}
                    @endif
                </span>
            </a>
        </section>

        {{-- Ripassi Spaced Retrieval in scadenza --}}
        @if ($dueReviews !== [])
            <section id="ripassi-in-scadenza" class="scroll-mt-20 overflow-hidden rounded-2xl border border-warning-border bg-warning-surface">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-warning-border/60 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning">
                            <x-ui.icon name="clock-3" :size="18" />
                        </span>
                        <div>
                            <h2 class="font-display text-base font-bold text-ink">Ripassi Spaced Retrieval in scadenza</h2>
                            <p class="text-xs text-muted">Ripeti questi quiz per consolidare la memoria prima del prossimo appello.</p>
                        </div>
                    </div>
                    <x-ui.pill tone="warning" class="tabular-nums">
                        {{ count($dueReviews) }} {{ count($dueReviews) === 1 ? 'da ripassare' : 'da ripassare' }}
                    </x-ui.pill>
                </div>

                <div class="divide-y divide-warning-border/50">
                    @foreach ($dueReviews as $review)
                        <article class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:flex-nowrap">
                            <div class="min-w-0">
                                <h3 class="truncate font-display text-base font-bold text-ink">{{ $review['item_title'] }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                                    <span class="font-semibold text-warning">{{ $review['course_name'] }}</span>
                                    <span class="text-muted">{{ $review['plan_title'] }}</span>
                                    <span class="text-muted tabular-nums">
                                        Scadenza {{ $review['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                    </span>
                                    <span class="text-muted tabular-nums">
                                        {{ $review['consecutive_quiz_passes'] }} superamenti consecutivi
                                    </span>
                                </div>
                            </div>
                            <a
                                href="{{ route('study-plans.show', ['studyPlan' => $review['plan_id'], 'item' => $review['item_id']]) }}"
                                class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-warning px-4 text-xs font-semibold text-warning-contrast shadow-2xs transition-opacity hover:opacity-90"
                            >
                                Inizia ripasso
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid items-start gap-8 min-[1110px]:grid-cols-[minmax(0,1.72fr)_minmax(330px,1fr)]">
            <div class="min-w-0 space-y-8">
                {{-- Piani in corso --}}
                <section id="continua-a-studiare" class="scroll-mt-20">
                    <x-ui.section-title title="Continua a studiare" :to="route('study-plans.create')" link="Nuovo piano" />

                    @if ($inProgressPlans !== [])
                        <div class="space-y-3.5">
                            @foreach ($inProgressPlans as $plan)
                                @php
                                    $completionPct = (int) round($plan['completion_percentage']);
                                @endphp
                                <article class="rounded-xl border border-line bg-surface/65 p-5 transition-colors duration-150 hover:border-brand/35 hover:bg-surface">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <h3 class="font-display text-base leading-snug font-bold text-ink">
                                                {{ $plan['title'] }}
                                            </h3>
                                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                                <x-ui.pill tone="info">{{ $plan['course_code'] }}</x-ui.pill>
                                                <span class="text-xs font-medium text-muted">{{ $plan['course_name'] }}</span>
                                                @if ($plan['spaced_retrieval_enabled'])
                                                    <x-ui.pill tone="success">Spaced Retrieval</x-ui.pill>
                                                @endif
                                            </div>
                                            <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted tabular-nums">
                                                <span>Autore: {{ $plan['author_name'] }}</span>
                                                <span>{{ $plan['completed_items'] }}/{{ $plan['total_items'] }} file completati</span>
                                                @if ($plan['average_quiz_score'] !== null)
                                                    <span class="font-medium text-ink">Media quiz {{ number_format($plan['average_quiz_score'], 0) }}%</span>
                                                @endif
                                                @if ($plan['next_review_date'] !== null)
                                                    <span>Ripasso {{ $plan['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <x-ui.button variant="secondary" :href="route('study-plans.show', $plan['plan_id'])" class="shrink-0 self-start">
                                            Continua
                                        </x-ui.button>
                                    </div>
                                    <div class="mt-4 flex items-center gap-3">
                                        <div class="flex-1">
                                            <x-ui.progress-bar :value="$completionPct" :label="'Avanzamento ' . $plan['title']" />
                                        </div>
                                        <span class="min-w-10 text-right text-xs font-semibold text-brand tabular-nums">
                                            {{ $completionPct }}%
                                        </span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <x-ui.empty title="Nessun piano in corso" description="Crea il tuo primo piano di studio oppure avvia uno dei percorsi disponibili nei tuoi insegnamenti.">
                            <x-slot:action>
                                <x-ui.button variant="primary" :href="route('study-plans.create')">Crea piano di studio</x-ui.button>
                            </x-slot:action>
                        </x-ui.empty>
                    @endif
                </section>

                {{-- Piani completati --}}
                @if ($completedPlans !== [])
                    <section>
                        <x-ui.section-title title="Piani completati" />
                        <div class="divide-y divide-line overflow-hidden rounded-xl border border-success-border/75 bg-panel">
                            @foreach ($completedPlans as $plan)
                                <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:flex-nowrap">
                                    <div class="min-w-0">
                                        <h3 class="font-display text-sm font-bold text-ink">{{ $plan['title'] }}</h3>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs tabular-nums">
                                            <x-ui.pill tone="success">Completato</x-ui.pill>
                                            <span class="font-medium text-muted">{{ $plan['course_name'] }}</span>
                                            @if ($plan['average_quiz_score'] !== null)
                                                <span class="font-semibold text-ink">Media quiz {{ number_format($plan['average_quiz_score'], 0) }}%</span>
                                            @endif
                                            <span class="text-muted">{{ $plan['completed_items'] }}/{{ $plan['total_items'] }} file</span>
                                        </div>
                                    </div>
                                    <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="inline-flex min-h-9 shrink-0 items-center rounded-lg px-3 text-xs font-semibold text-brand transition-colors hover:bg-brand-soft">
                                        Riapri per ripasso
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Avanzamento per insegnamento --}}
                <section aria-label="Avanzamento per insegnamento">
                    <x-ui.section-title title="I miei insegnamenti" :to="route('materials.subjects')" link="Tutte le materie" />

                    @if ($courseBreakdown !== [])
                        <div class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-panel">
                            @foreach ($courseBreakdown as $course)
                                @php
                                    $courseCompletion = (int) round($course['average_completion']);
                                @endphp
                                <div class="space-y-2.5 px-5 py-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex min-w-0 flex-wrap items-center gap-2">
                                            <a href="{{ route('materials.subject', $course['course_id']) }}" class="font-display text-sm font-bold text-ink hover:text-brand">
                                                {{ $course['name'] }}
                                            </a>
                                            <span class="text-xs text-muted tabular-nums">{{ $course['code'] }}</span>
                                            <span class="text-xs text-muted tabular-nums">{{ $course['credits'] }} CFU</span>
                                        </div>
                                        <div class="flex items-center gap-3 text-xs font-medium tabular-nums">
                                            @if ($course['average_quiz_score'] !== null)
                                                <span class="font-semibold text-success">Quiz {{ number_format($course['average_quiz_score'], 0) }}%</span>
                                            @endif
                                            <span class="text-muted">{{ $course['completed_items'] }}/{{ $course['total_items'] }} file</span>
                                            <span class="min-w-9 text-right font-semibold text-brand">{{ $courseCompletion }}%</span>
                                        </div>
                                    </div>
                                    <x-ui.progress-bar :value="$courseCompletion" :tone="$courseCompletion >= 100 ? 'success' : 'brand'" :label="'Avanzamento ' . $course['name']" />
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-ui.panel class="p-5 text-sm text-muted">
                            Non risultano ancora insegnamenti attivi sul tuo profilo.
                        </x-ui.panel>
                    @endif
                </section>

                {{-- Piani consigliati --}}
                @if ($availablePlans !== [])
                    <section>
                        <x-ui.section-title title="Piani consigliati nei tuoi corsi" />
                        <div class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-panel">
                            @foreach ($availablePlans as $plan)
                                <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:flex-nowrap">
                                    <div class="min-w-0">
                                        <h3 class="font-display text-sm font-bold text-ink">{{ $plan['title'] }}</h3>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted tabular-nums">
                                            <span class="font-semibold text-brand">{{ $plan['course_code'] }}</span>
                                            <span>{{ $plan['course_name'] }}</span>
                                            <span>Autore: {{ $plan['author_name'] }}</span>
                                            <span>{{ $plan['items_count'] }} file</span>
                                        </div>
                                    </div>
                                    <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="inline-flex min-h-9 shrink-0 items-center rounded-lg px-3 text-xs font-semibold text-brand transition-colors hover:bg-brand-soft">
                                        Avvia piano
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            {{-- Colonna destra: Andamento quiz con soglia 75% + Prossimi ripassi --}}
            <div class="min-w-0 space-y-8">
                <section id="andamento-quiz" class="scroll-mt-20">
                    <x-ui.section-title title="Andamento quiz" />
                    <x-ui.panel class="p-5">
                        @if ($recentAttempts !== [])
                            @php
                                $chartAttempts = array_reverse($recentAttempts);
                            @endphp
                            <div class="mb-5" role="img" aria-label="Grafico punteggi degli ultimi tentativi quiz rispetto alla soglia del 75%">
                                <div class="relative flex min-h-36 items-end gap-3 border-b border-line-strong pr-11 pt-2">
                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-28">
                                        <div class="recapp-threshold-75 absolute inset-x-0 z-20 flex items-center justify-end border-t border-dashed border-line-strong">
                                            <span class="-translate-y-1/2 rounded bg-panel px-1.5 text-[11px] font-semibold text-muted tabular-nums">75%</span>
                                        </div>
                                    </div>
                                    @foreach ($chartAttempts as $attempt)
                                        @php
                                            $barHeight = max(8, (int) round($attempt['score_percentage']));
                                        @endphp
                                        <div class="relative z-10 flex min-w-0 flex-1 flex-col items-center gap-1.5">
                                            <span class="text-xs font-semibold tabular-nums {{ $attempt['passed'] ? 'text-success' : 'text-danger' }}">
                                                {{ (int) round($attempt['score_percentage']) }}%
                                            </span>
                                            <div class="mx-auto flex h-28 w-full max-w-12 items-end justify-center rounded-t-md bg-surface-subtle/80">
                                                <div
                                                    class="w-full rounded-t-md {{ $attempt['passed'] ? 'bg-success' : 'bg-danger' }} recapp-h-{{ $barHeight }}"
                                                    title="{{ $attempt['material_title'] }}: {{ number_format($attempt['score_percentage'], 0) }}% ({{ $attempt['passed'] ? 'Superato' : 'Da ripetere' }})"
                                                ></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                                    <span>Ultimi {{ count($chartAttempts) }} tentativi</span>
                                    <span class="inline-flex items-center gap-1 font-medium text-success">
                                        <x-ui.icon name="check" :size="12" /> Superato
                                    </span>
                                    <span class="inline-flex items-center gap-1 font-medium text-danger">
                                        <x-ui.icon name="x" :size="12" /> Da ripetere
                                    </span>
                                </div>
                            </div>

                            <ul class="divide-y divide-line border-t border-line">
                                @foreach ($recentAttempts as $attempt)
                                    <li class="flex items-center justify-between gap-3 py-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink">{{ $attempt['material_title'] }}</p>
                                            <p class="mt-0.5 truncate text-xs text-muted tabular-nums">
                                                {{ $attempt['course_name'] }} ({{ $attempt['completed_at']->timezone(config('app.timezone'))->format('d/m H:i') }})
                                            </p>
                                        </div>
                                        <div class="shrink-0 text-right tabular-nums">
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $attempt['passed'] ? 'border-success-border bg-success-soft text-success' : 'border-danger-border bg-danger-soft text-danger' }}">
                                                <x-ui.icon :name="$attempt['passed'] ? 'check' : 'x'" :size="12" />
                                                <span>{{ number_format($attempt['score_percentage'], 0) }}%</span>
                                                <span class="sr-only">{{ $attempt['passed'] ? 'Superato' : 'Da ripetere' }}</span>
                                            </span>
                                            <p class="mt-1 text-[11px] text-muted">
                                                {{ $attempt['correct_answers'] }}/{{ $attempt['total_questions'] }} corrette
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm leading-relaxed text-muted text-pretty">
                                Nessun tentativo quiz completato finora. Completa un quiz in un piano di studio per visualizzare il grafico di andamento.
                            </p>
                        @endif

                        <div class="mt-3 border-t border-line pt-3">
                            <a href="{{ route('identity.profile') }}" class="flex min-h-10 items-center justify-center rounded-lg text-sm font-semibold text-brand transition-colors hover:bg-brand-soft">
                                Apri il profilo completo
                            </a>
                        </div>
                    </x-ui.panel>
                </section>

                @if ($upcomingReviews !== [])
                    <section>
                        <x-ui.section-title title="Prossimi ripassi programmati" />
                        <x-ui.panel class="divide-y divide-line overflow-hidden">
                            @foreach ($upcomingReviews as $review)
                                <div class="flex items-center justify-between gap-3 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $review['item_title'] }}</p>
                                        <p class="mt-0.5 truncate text-xs text-muted">{{ $review['plan_title'] }}</p>
                                    </div>
                                    <x-ui.pill tone="brand" class="shrink-0 tabular-nums">
                                        {{ $review['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y') }}
                                    </x-ui.pill>
                                </div>
                            @endforeach
                        </x-ui.panel>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
