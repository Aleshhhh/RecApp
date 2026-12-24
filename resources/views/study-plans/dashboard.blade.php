@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        {{-- Intestazione studente essenziale --}}
        <header class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-5">
            <div class="min-w-0">
                <h1 class="font-display text-2xl font-bold tracking-[-0.02em] text-balance text-ink sm:text-3xl">
                    Ciao, {{ $firstName }}!
                </h1>
                <p class="mt-1.5 max-w-[68ch] text-sm text-pretty text-muted">
                    @if ($summary['due_reviews_count'] > 0)
                        Hai <strong class="font-mono font-semibold text-warning tabular-nums">{{ $summary['due_reviews_count'] }}</strong> {{ $summary['due_reviews_count'] === 1 ? 'ripasso Spaced Retrieval in scadenza' : 'ripassi Spaced Retrieval in scadenza' }} oggi.
                    @elseif ($inProgressPlans !== [])
                        Continua il tuo percorso di apprendimento attivo e consolida i tuoi risultati.
                    @else
                        Pronto per una nuova sessione di studio? Crea o avvia un piano di studio.
                    @endif
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs font-medium text-muted">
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
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="calendar-days" :size="14" class="text-muted" />
                            <span>Immatricolazione <span class="font-mono tabular-nums">{{ $profile->enrollment_year }}/{{ substr((string) ($profile->enrollment_year + 1), -2) }}</span></span>
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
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

        {{-- Signature: Fascia Libretto & Appelli (RF-3.4) --}}
        <section
            aria-label="Indicatori di apprendimento"
            class="grid grid-cols-2 divide-x divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel sm:grid-cols-3 xl:grid-cols-5 xl:divide-y-0"
        >
            <a href="{{ route('identity.profile') }}" class="group flex min-w-0 flex-col justify-between gap-2 px-4 py-4 transition-colors duration-150 hover:bg-surface sm:px-5">
                <span class="text-xs font-medium text-muted">Punti &middot; Streak {{ $summary['current_streak'] }}g</span>
                <span class="font-mono text-2xl font-semibold tracking-tight text-ink tabular-nums group-hover:text-brand">
                    {{ number_format($summary['total_points'], 0, ',', '.') }}
                </span>
            </a>

            <a href="#continua-a-studiare" class="group flex min-w-0 flex-col justify-between gap-2 px-4 py-4 transition-colors duration-150 hover:bg-surface sm:px-5">
                <span class="text-xs font-medium text-muted">PDF completati</span>
                <span class="font-mono text-2xl font-semibold tracking-tight text-ink tabular-nums group-hover:text-brand">
                    {{ $summary['completed_files_count'] }}
                </span>
            </a>

            <a href="#andamento-quiz" class="group flex min-w-0 flex-col justify-between gap-2 px-4 py-4 transition-colors duration-150 hover:bg-surface sm:px-5">
                <span class="text-xs font-medium text-muted">
                    Quiz superati
                    @if ($summary['overall_quiz_average'] !== null)
                        <span class="font-mono tabular-nums">&middot; {{ number_format($summary['overall_quiz_average'], 0) }}%</span>
                    @endif
                </span>
                <span class="font-mono text-2xl font-semibold tracking-tight text-success tabular-nums">
                    {{ $summary['passed_quizzes_count'] }}
                </span>
            </a>

            <a href="#continua-a-studiare" class="group flex min-w-0 flex-col justify-between gap-2 px-4 py-4 transition-colors duration-150 hover:bg-surface sm:px-5">
                <span class="text-xs font-medium text-muted tabular-nums">
                    Piani seguiti ({{ $summary['completed_plans_count'] }} {{ $summary['completed_plans_count'] === 1 ? 'concluso' : 'conclusi' }})
                </span>
                <span class="font-mono text-2xl font-semibold tracking-tight text-ink tabular-nums group-hover:text-brand">
                    {{ $summary['active_plans_count'] }}
                </span>
            </a>

            <a
                href="{{ $summary['due_reviews_count'] > 0 ? '#ripassi-in-scadenza' : route('gamification.leaderboard') }}"
                class="group col-span-2 flex min-w-0 flex-col justify-between gap-2 px-4 py-4 transition-colors duration-150 sm:col-span-1 sm:px-5 {{ $summary['due_reviews_count'] > 0 ? 'bg-warning-surface hover:bg-warning-soft/70' : 'hover:bg-surface' }}"
            >
                <span class="text-xs font-medium {{ $summary['due_reviews_count'] > 0 ? 'text-warning' : 'text-muted' }}">
                    {{ $summary['due_reviews_count'] > 0 ? 'Ripassi in scadenza' : 'In classifica' }}
                </span>
                <span class="font-mono text-2xl font-semibold tracking-tight tabular-nums {{ $summary['due_reviews_count'] > 0 ? 'text-warning' : 'text-ink group-hover:text-brand' }}">
                    @if ($summary['due_reviews_count'] > 0)
                        {{ $summary['due_reviews_count'] }}
                    @else
                        #{{ $summary['leaderboard_rank'] }}
                    @endif
                </span>
            </a>
        </section>

        {{-- Registro ripassi Spaced Retrieval in scadenza --}}
        @if ($dueReviews !== [])
            <section id="ripassi-in-scadenza" class="scroll-mt-20 overflow-hidden rounded-lg border border-warning-border bg-warning-surface">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-warning-border/70 px-5 py-3.5">
                    <div class="flex items-center gap-2.5">
                        <x-ui.icon name="clock-3" :size="18" class="shrink-0 text-warning" />
                        <div>
                            <h2 class="font-display text-base font-bold text-ink">Ripassi Spaced Retrieval in scadenza</h2>
                            <p class="text-xs text-muted">Ripeti questi quiz per consolidare la memoria a lungo termine.</p>
                        </div>
                    </div>
                    <x-ui.pill tone="warning" class="font-mono tabular-nums">
                        {{ count($dueReviews) }} {{ count($dueReviews) === 1 ? 'ripasso in scadenza' : 'ripassi in scadenza' }}
                    </x-ui.pill>
                </div>

                <div class="divide-y divide-warning-border/60">
                    @foreach ($dueReviews as $review)
                        <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 sm:flex-nowrap">
                            <div class="min-w-0">
                                <h3 class="truncate font-display text-sm font-bold text-ink">{{ $review['item_title'] }}</h3>
                                <p class="mt-0.5 text-xs font-medium text-warning">{{ $review['course_name'] }} &middot; {{ $review['plan_title'] }}</p>
                                <p class="mt-0.5 text-xs text-muted">
                                    Previsto <span class="font-mono tabular-nums">{{ $review['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                    &middot; Superamenti consecutivi: <span class="font-mono tabular-nums">{{ $review['consecutive_quiz_passes'] }}</span>
                                </p>
                            </div>
                            <a
                                href="{{ route('study-plans.show', ['studyPlan' => $review['plan_id'], 'item' => $review['item_id']]) }}"
                                class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-md bg-warning px-3.5 text-xs font-semibold text-warning-contrast transition-opacity hover:opacity-90"
                            >
                                Ripassa
                                <x-ui.icon name="arrow-right" :size="14" />
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid items-start gap-6 min-[1110px]:grid-cols-[minmax(0,1.85fr)_minmax(320px,1fr)]">
            <div class="space-y-6">
                {{-- Registro syllabus: Continua a studiare --}}
                <section id="continua-a-studiare" class="scroll-mt-20">
                    <x-ui.section-title title="Continua a studiare" :to="route('study-plans.create')" link="Nuovo piano di studio" />

                    @if ($inProgressPlans !== [])
                        <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                            @foreach ($inProgressPlans as $plan)
                                @php
                                    $completionPct = (int) round($plan['completion_percentage']);
                                @endphp
                                <article class="min-w-0 px-5 py-4 transition-colors duration-150 hover:bg-surface/60">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <h3 class="font-display text-base leading-snug font-bold text-ink">
                                                {{ $plan['title'] }}
                                            </h3>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                <x-ui.pill tone="info" class="font-mono">{{ $plan['course_code'] }}</x-ui.pill>
                                                <span class="text-xs font-medium text-muted">{{ $plan['course_name'] }}</span>
                                                @if ($plan['spaced_retrieval_enabled'])
                                                    <x-ui.pill tone="success">Spaced Retrieval</x-ui.pill>
                                                @endif
                                            </div>
                                            <p class="mt-1.5 text-xs text-muted tabular-nums">
                                                Di {{ $plan['author_name'] }}
                                                &middot; <span class="font-mono">{{ $plan['completed_items'] }}/{{ $plan['total_items'] }}</span> {{ $plan['total_items'] === 1 ? 'file' : 'file' }}
                                                @if ($plan['average_quiz_score'] !== null)
                                                    &middot; Media quiz <span class="font-mono">{{ number_format($plan['average_quiz_score'], 0) }}%</span>
                                                @endif
                                                @if ($plan['next_review_date'] !== null)
                                                    &middot; Ripasso <span class="font-mono">{{ $plan['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y') }}</span>
                                                @endif
                                            </p>
                                        </div>
                                        <x-ui.button variant="subtle" :href="route('study-plans.show', $plan['plan_id'])" class="-ml-4 shrink-0 self-start sm:ml-0 sm:self-center">
                                            Continua
                                            <x-ui.icon name="arrow-right" :size="15" />
                                        </x-ui.button>
                                    </div>
                                    <div class="mt-3 flex items-center gap-3">
                                        <div class="flex-1">
                                            <x-ui.progress-bar :value="$completionPct" :label="'Avanzamento ' . $plan['title']" />
                                        </div>
                                        <span class="min-w-10 text-right font-mono text-xs font-semibold text-brand tabular-nums">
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
                        <div class="divide-y divide-line overflow-hidden rounded-lg border border-success-border bg-panel">
                            @foreach ($completedPlans as $plan)
                                <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 sm:flex-nowrap">
                                    <div class="min-w-0">
                                        <h3 class="font-display text-sm font-bold text-ink">{{ $plan['title'] }}</h3>
                                        <div class="mt-1 flex flex-wrap items-center gap-2">
                                            <x-ui.pill tone="success">Completato 100%</x-ui.pill>
                                            @if ($plan['average_quiz_score'] !== null)
                                                <span class="text-xs font-semibold text-ink tabular-nums">
                                                    Media quiz <span class="font-mono">{{ number_format($plan['average_quiz_score'], 0) }}%</span>
                                                </span>
                                            @endif
                                            <span class="text-xs text-muted tabular-nums">
                                                &middot; {{ $plan['course_name'] }} &middot; {{ $plan['completed_items'] }}/{{ $plan['total_items'] }} file
                                            </span>
                                        </div>
                                    </div>
                                    <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="inline-flex min-h-10 shrink-0 items-center gap-1.5 text-xs font-semibold text-brand hover:underline">
                                        Riapri per ripasso
                                        <x-ui.icon name="arrow-right" :size="14" />
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Avanzamento per insegnamento (RF-3.4 / RNF-4.3) --}}
                <section aria-label="Avanzamento per insegnamento">
                    <x-ui.section-title title="I miei insegnamenti" :to="route('materials.subjects')" link="Tutte le materie" />

                    @if ($courseBreakdown !== [])
                        <x-ui.panel class="divide-y divide-line overflow-hidden">
                            @foreach ($courseBreakdown as $course)
                                @php
                                    $courseCompletion = (int) round($course['average_completion']);
                                @endphp
                                <div class="space-y-2 px-5 py-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <a href="{{ route('materials.subject', $course['course_id']) }}" class="font-display font-bold text-ink hover:text-brand hover:underline">
                                                {{ $course['name'] }}
                                            </a>
                                            <span class="ml-1.5 font-mono text-[11px] text-muted tabular-nums">
                                                {{ $course['code'] }} &middot; {{ $course['credits'] }} CFU
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 text-xs font-medium tabular-nums">
                                            @if ($course['average_quiz_score'] !== null)
                                                <span class="text-success">Quiz <span class="font-mono">{{ number_format($course['average_quiz_score'], 0) }}%</span></span>
                                            @endif
                                            <span class="text-muted"><span class="font-mono">{{ $course['completed_items'] }}/{{ $course['total_items'] }}</span> file</span>
                                            <span class="min-w-9 text-right font-mono font-semibold text-brand">{{ $courseCompletion }}%</span>
                                        </div>
                                    </div>
                                    <x-ui.progress-bar :value="$courseCompletion" :tone="$courseCompletion >= 100 ? 'success' : 'brand'" :label="'Avanzamento ' . $course['name']" />
                                </div>
                            @endforeach
                        </x-ui.panel>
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
                        <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel">
                            @foreach ($availablePlans as $plan)
                                <article class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 sm:flex-nowrap">
                                    <div class="min-w-0">
                                        <h3 class="font-display text-sm font-bold text-ink">{{ $plan['title'] }}</h3>
                                        <p class="mt-0.5 text-xs text-muted tabular-nums">
                                            <span class="font-mono font-semibold text-info">{{ $plan['course_code'] }}</span>
                                            &middot; {{ $plan['course_name'] }}
                                            &middot; Di {{ $plan['author_name'] }}
                                            &middot; <span class="font-mono">{{ $plan['items_count'] }}</span> file
                                        </p>
                                    </div>
                                    <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="inline-flex min-h-10 shrink-0 items-center gap-1.5 text-xs font-semibold text-brand hover:underline">
                                        Avvia piano
                                        <x-ui.icon name="arrow-right" :size="14" />
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            {{-- Colonna destra: Andamento quiz con soglia 75% + Prossimi ripassi --}}
            <div class="space-y-6">
                <section id="andamento-quiz" class="scroll-mt-20">
                    <x-ui.section-title title="Andamento quiz" />
                    <x-ui.panel class="p-5">
                        @if ($recentAttempts !== [])
                            @php
                                $chartAttempts = array_reverse($recentAttempts);
                            @endphp
                            <div class="mb-4" role="img" aria-label="Grafico punteggi degli ultimi tentativi quiz rispetto alla soglia del 75%">
                                <div class="relative flex min-h-32 items-end gap-3 border-b border-line-strong pr-10 pt-2">
                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24">
                                        <div class="recapp-threshold-75 absolute inset-x-0 z-20 flex items-center justify-end border-t border-dashed border-line-strong">
                                            <span class="-translate-y-1/2 rounded bg-panel px-1 font-mono text-[10px] font-semibold text-muted tabular-nums">75%</span>
                                        </div>
                                    </div>
                                    @foreach ($chartAttempts as $attempt)
                                        @php
                                            $barHeight = max(8, (int) round($attempt['score_percentage']));
                                        @endphp
                                        <div class="relative z-10 flex min-w-0 flex-1 flex-col items-center gap-1.5">
                                            <span class="font-mono text-[11px] font-semibold tabular-nums {{ $attempt['passed'] ? 'text-success' : 'text-danger' }}">
                                                {{ (int) round($attempt['score_percentage']) }}%
                                            </span>
                                            <div class="mx-auto flex h-24 w-full max-w-14 items-end justify-center rounded-t-sm bg-surface-subtle/60">
                                                <div
                                                    class="w-full rounded-t-sm {{ $attempt['passed'] ? 'bg-success' : 'bg-danger' }} recapp-h-{{ $barHeight }}"
                                                    title="{{ $attempt['material_title'] }}: {{ number_format($attempt['score_percentage'], 0) }}% ({{ $attempt['passed'] ? 'Superato' : 'Da ripetere' }})"
                                                ></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                                    <span>Ultimi {{ count($chartAttempts) }} tentativi</span>
                                    <span class="inline-flex items-center gap-1 text-success">
                                        <x-ui.icon name="check" :size="12" /> Superato
                                    </span>
                                    <span class="inline-flex items-center gap-1 text-danger">
                                        <x-ui.icon name="x" :size="12" /> Da ripetere
                                    </span>
                                </p>
                            </div>

                            <ul class="divide-y divide-line border-t border-line">
                                @foreach ($recentAttempts as $attempt)
                                    <li class="flex items-center justify-between gap-3 py-2.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink">{{ $attempt['material_title'] }}</p>
                                            <p class="truncate text-xs text-muted tabular-nums">
                                                {{ $attempt['course_name'] }} &middot; <span class="font-mono">{{ $attempt['completed_at']->timezone(config('app.timezone'))->format('d/m H:i') }}</span>
                                            </p>
                                        </div>
                                        <div class="shrink-0 text-right tabular-nums">
                                            <span class="inline-flex items-center gap-1 rounded border px-2 py-0.5 font-mono text-xs font-semibold {{ $attempt['passed'] ? 'border-success-border bg-success-soft text-success' : 'border-danger-border bg-danger-soft text-danger' }}">
                                                <x-ui.icon :name="$attempt['passed'] ? 'check' : 'x'" :size="12" />
                                                <span>{{ number_format($attempt['score_percentage'], 0) }}%</span>
                                                <span class="sr-only">{{ $attempt['passed'] ? 'Superato' : 'Da ripetere' }}</span>
                                            </span>
                                            <p class="mt-0.5 font-mono text-[11px] text-muted">
                                                {{ $attempt['correct_answers'] }}/{{ $attempt['total_questions'] }}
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

                        <a href="{{ route('identity.profile') }}" class="mt-3 flex min-h-10 items-center justify-center gap-1.5 border-t border-line pt-2 text-sm font-semibold text-brand hover:underline">
                            Vai al profilo completo
                            <x-ui.icon name="arrow-right" :size="15" />
                        </a>
                    </x-ui.panel>
                </section>

                @if ($upcomingReviews !== [])
                    <section>
                        <x-ui.section-title title="Prossimi ripassi programmati" />
                        <x-ui.panel class="divide-y divide-line overflow-hidden">
                            @foreach ($upcomingReviews as $review)
                                <div class="flex items-center justify-between gap-3 px-4 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $review['item_title'] }}</p>
                                        <p class="truncate text-xs text-muted">{{ $review['plan_title'] }}</p>
                                    </div>
                                    <x-ui.pill tone="brand" class="shrink-0 font-mono tabular-nums">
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
