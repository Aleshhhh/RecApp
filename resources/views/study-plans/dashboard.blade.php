@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6 lg:space-y-[25px]">
        {{-- Hero di benvenuto --}}
        <div class="relative isolate overflow-hidden rounded-[22px] border border-brand/20 bg-brand-soft px-5 py-6 sm:px-8 lg:px-9 lg:py-[27px]">
            <x-ui.study-art />
            <div class="relative max-w-[60ch] sm:max-w-[58%]">
                <h1 class="font-display text-[clamp(2rem,4vw,3rem)] leading-[1.08] font-extrabold tracking-[-0.03em] text-balance">
                    Ciao, {{ $firstName }}!
                </h1>
                <p class="mt-2.5 text-[15px] leading-relaxed text-muted text-pretty">
                    @if ($summary['due_reviews_count'] > 0)
                        Hai <strong class="tabular-nums">{{ $summary['due_reviews_count'] }}</strong> {{ $summary['due_reviews_count'] === 1 ? 'ripasso Spaced Retrieval in scadenza' : 'ripassi Spaced Retrieval in scadenza' }} oggi.
                    @elseif ($inProgressPlans !== [])
                        Continua il tuo percorso di apprendimento attivo e consolida i tuoi risultati.
                    @else
                        Pronto per una nuova sessione di studio? Crea o avvia un piano di studio.
                    @endif
                </p>
                <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 font-bold text-brand-ink">
                    <span class="flex items-center gap-2">
                        <x-ui.icon name="graduation-cap" :size="19" />
                        <span>Politecnico di Bari</span>
                    </span>
                    @if ($degreeProgram !== null)
                        <span class="flex items-center gap-2">
                            <x-ui.icon name="book-open" :size="16" />
                            <span>{{ $degreeProgram->name }} ({{ $degreeProgram->code }})</span>
                        </span>
                    @endif
                    @if ($profile?->enrollment_year)
                        <span class="flex items-center gap-2 tabular-nums">
                            <x-ui.icon name="calendar-days" :size="16" />
                            <span>Immatricolazione {{ $profile->enrollment_year }}/{{ substr((string) ($profile->enrollment_year + 1), -2) }}</span>
                        </span>
                    @endif
                </div>
                <div class="mt-5 flex flex-wrap gap-2.5">
                    <x-ui.button variant="primary" :href="route('study-plans.create')">
                        <x-ui.icon name="layers-3" :size="16" />
                        Crea piano di studio
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('materials.subjects')">
                        <x-ui.icon name="book-open" :size="16" />
                        Esplora le materie
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- KPI principali (RF-3.4) --}}
        @php
            $dueCount = $summary['due_reviews_count'];
            $quizAverage = $summary['overall_quiz_average'] === null ? '' : ' · '.number_format($summary['overall_quiz_average'], 0).'%';
            $completedPlansLabel = trans_choice(':count concluso|:count conclusi', $summary['completed_plans_count']);
            $kpis = [
                ['url' => route('identity.profile'), 'icon' => 'zap', 'tone' => 'bg-brand-soft text-brand-ink', 'value' => number_format($summary['total_points'], 0, ',', '.'), 'label' => trans_choice('Punto|Punti', $summary['total_points']).' · Streak '.$summary['current_streak'].'g'],
                ['url' => '#continua-a-studiare', 'icon' => 'file-text', 'tone' => 'bg-info-soft text-info', 'value' => $summary['completed_files_count'], 'label' => trans_choice('PDF completato|PDF completati', $summary['completed_files_count'])],
                ['url' => '#andamento-quiz', 'icon' => 'circle-help', 'tone' => 'bg-success-soft text-success', 'value' => $summary['passed_quizzes_count'], 'label' => trans_choice('Quiz superato|Quiz superati', $summary['passed_quizzes_count']).$quizAverage],
                ['url' => route('study-plans.index'), 'icon' => 'layers-3', 'tone' => 'bg-accent-soft text-accent', 'value' => $summary['active_plans_count'], 'label' => trans_choice('Piano seguito|Piani seguiti', $summary['active_plans_count'])." ({$completedPlansLabel})"],
                $dueCount > 0
                    ? ['url' => '#ripassi-in-scadenza', 'icon' => 'clock-3', 'tone' => 'bg-warning-soft text-warning', 'value' => $dueCount, 'label' => trans_choice('Ripasso in scadenza|Ripassi in scadenza', $dueCount)]
                    : ['url' => route('gamification.leaderboard'), 'icon' => 'trophy', 'tone' => 'bg-warning-soft text-warning', 'value' => '#'.$summary['leaderboard_rank'], 'label' => 'In classifica'],
            ];
        @endphp
        <section aria-label="Indicatori di apprendimento" class="grid grid-cols-2 gap-3 sm:grid-cols-6 xl:grid-cols-5 xl:gap-4">
            @foreach ($kpis as $kpi)
                {{-- Phones: two per row, the last one full width. Tablets: three, then two. --}}
                <a href="{{ $kpi['url'] }}" class="flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-panel p-4 transition-colors last:col-span-2 hover:border-brand/50 sm:col-span-2 sm:nth-[n+4]:col-span-3 xl:col-span-1 xl:nth-[n+4]:col-span-1">
                    <span class="grid size-[42px] shrink-0 place-items-center rounded-xl {{ $kpi['tone'] }}">
                        <x-ui.icon :name="$kpi['icon']" :size="20" :stroke-width="1.9" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-[24px] leading-none font-extrabold tracking-tight tabular-nums">{{ $kpi['value'] }}</p>
                        <p class="mt-1.5 text-sm leading-snug text-muted tabular-nums">{{ $kpi['label'] }}</p>
                    </div>
                </a>
            @endforeach
        </section>

        {{-- Missioni giornaliere di oggi (RF-6.6) --}}
        @if (! empty($dailyMissions['missions']))
            <x-ui.panel class="space-y-3 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">Missioni di oggi</h2>
                        <p class="text-xs text-muted tabular-nums">
                            {{ $dailyMissions['completed_count'] }} / {{ $dailyMissions['total_count'] }} completate &middot; bonus finale +{{ $dailyMissions['all_completed_bonus'] }} pt
                        </p>
                    </div>
                    <x-ui.button variant="secondary" :href="route('gamification.badges')">
                        Vedi missioni e badge
                    </x-ui.button>
                </div>

                <div class="grid gap-3 md:grid-cols-3">
                    @foreach ($dailyMissions['missions'] as $mission)
                        <div class="rounded-xl border {{ $mission['completed'] ? 'border-success/40 bg-success-soft/40' : 'border-line bg-surface/60' }} p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-extrabold text-ink">{{ $mission['title'] }}</span>
                                <x-ui.pill :tone="$mission['completed'] ? 'teal' : 'neutral'" class="tabular-nums">
                                    {{ $mission['completed'] ? 'Completata' : '+'.$mission['reward_points'].' pt' }}
                                </x-ui.pill>
                            </div>
                            <p class="mt-1 text-xs text-muted">{{ $mission['description'] }}</p>
                            <div class="mt-2.5 space-y-1">
                                <div class="flex justify-between text-xs font-bold tabular-nums text-muted">
                                    <span>{{ $mission['progress_count'] }} / {{ $mission['target_count'] }}</span>
                                    <span>{{ $mission['progress_percent'] }}%</span>
                                </div>
                                <x-ui.progress-bar :value="$mission['progress_percent']" :label="'Avanzamento missione '.$mission['title']" />
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($nextBadge !== null)
                    <a href="{{ route('gamification.badges') }}#{{ $nextBadge['slug'] }}" class="group -mx-2 flex items-center gap-4 rounded-xl px-2 py-1">
                        <x-recapp.badge-pin :badge="$nextBadge" :size="64" raw />
                        <span class="grid min-w-0 flex-1 gap-1">
                            <span class="text-sm font-extrabold text-ink group-hover:text-brand">Prossimo badge: {{ $nextBadge['name'] }}</span>
                            <span class="text-xs text-muted">{{ $nextBadge['description'] }}</span>
                            <span class="mt-1 flex items-center gap-3 text-xs font-bold text-muted tabular-nums">
                                <x-ui.progress-bar :value="$nextBadge['progress_percent']" :label="'Avanzamento badge '.$nextBadge['name']" class="max-w-80 flex-1" />
                                {{ $nextBadge['progress_current'] }} di {{ $nextBadge['progress_target'] }}
                            </span>
                        </span>
                    </a>
                @endif
            </x-ui.panel>
        @endif

        {{-- Ripassi Spaced Retrieval in scadenza --}}
        @if ($dueReviews !== [])
            <section id="ripassi-in-scadenza" class="scroll-mt-24 rounded-2xl border border-warning/40 bg-warning-soft/40 p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-9 place-items-center rounded-xl bg-warning-soft text-warning">
                            <x-ui.icon name="clock-3" :size="18" />
                        </span>
                        <div>
                            <h2 class="font-display text-lg font-extrabold text-ink">Ripassi Spaced Retrieval in scadenza</h2>
                            <p class="text-xs text-muted">Ripeti questi quiz per consolidare la memoria a lungo termine.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-warning-soft px-3 py-1 text-xs font-extrabold text-warning tabular-nums">
                        {{ count($dueReviews) }} {{ count($dueReviews) === 1 ? 'ripasso in scadenza' : 'ripassi in scadenza' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($dueReviews as $review)
                        <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-panel p-3.5 shadow-xs">
                            <div class="min-w-0 flex-[1_1_14rem]">
                                <p class="text-xs font-bold text-warning">{{ $review['course_name'] }} &middot; {{ $review['plan_title'] }}</p>
                                <h3 class="font-display text-[15px] font-extrabold text-ink">{{ $review['item_title'] }}</h3>
                                <p class="mt-0.5 text-xs text-muted tabular-nums">
                                    Previsto: {{ $review['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                    &middot; Superamenti consecutivi: {{ $review['consecutive_quiz_passes'] }}
                                </p>
                            </div>
                            <x-ui.button :href="route('study-plans.show', ['studyPlan' => $review['plan_id'], 'item' => $review['item_id']])" class="shrink-0">
                                Ripassa
                                <x-ui.icon name="arrow-right" :size="14" />
                            </x-ui.button>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 items-start gap-6 min-[1110px]:grid-cols-[minmax(0,1.9fr)_minmax(310px,1fr)]">
            <div class="space-y-6">
                {{-- Continua a studiare --}}
                <section id="continua-a-studiare" class="scroll-mt-24">
                    <x-ui.section-title title="Continua a studiare" :to="route('study-plans.index')" link="Tutti i piani di studio" />

                    @if ($inProgressPlans !== [])
                        <div class="grid gap-3">
                            @foreach ($inProgressPlans as $plan)
                                @php
                                    $completionPct = (int) round($plan['completion_percentage']);
                                @endphp
                                <article class="min-w-0 rounded-2xl border border-line bg-panel p-4 sm:px-[18px]">
                                    <div class="flex flex-wrap items-start gap-3 sm:flex-nowrap">
                                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand-ink">
                                            <x-ui.icon name="layers-3" :size="20" />
                                        </span>
                                        <div class="min-w-[160px] flex-1">
                                            <div class="mb-1.5 flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-bold text-brand-ink">
                                                    {{ $plan['course_code'] }} · {{ $plan['course_name'] }}
                                                </span>
                                                @if ($plan['spaced_retrieval_enabled'])
                                                    <span class="inline-flex items-center rounded-full bg-success-soft px-2.5 py-0.5 text-xs font-bold text-success">
                                                        Spaced Retrieval
                                                    </span>
                                                @endif
                                            </div>
                                            <h3 class="font-display text-[16px] leading-snug font-extrabold tracking-[-0.02em]">
                                                {{ $plan['title'] }}
                                            </h3>
                                            <p class="mt-1.5 text-xs text-muted tabular-nums">
                                                Di {{ $plan['author_name'] }}
                                                &middot; {{ $plan['completed_items'] }}/{{ $plan['total_items'] }} {{ $plan['total_items'] === 1 ? 'file completato' : 'file completati' }}
                                                @if ($plan['average_quiz_score'] !== null)
                                                    &middot; Media quiz {{ number_format($plan['average_quiz_score'], 0) }}%
                                                @endif
                                                @if ($plan['next_review_date'] !== null)
                                                    &middot; Prossimo ripasso {{ $plan['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y') }}
                                                @endif
                                            </p>
                                        </div>
                                        <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="flex min-h-11 items-center gap-2 rounded-xl bg-brand-soft px-3.5 font-bold text-brand transition-colors hover:bg-brand/20 sm:self-center">
                                            Continua
                                            <x-ui.icon name="arrow-right" :size="16" />
                                        </a>
                                    </div>
                                    <div class="mt-3 flex items-center gap-3">
                                        <div class="flex-1">
                                            <x-ui.progress-bar :value="$completionPct" :label="'Avanzamento ' . $plan['title']" />
                                        </div>
                                        <span class="min-w-10 text-right font-bold text-brand tabular-nums">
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
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($completedPlans as $plan)
                                <article class="flex flex-col justify-between rounded-2xl border border-success/40 bg-panel p-4">
                                    <div>
                                        <div class="mb-1.5 flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center rounded-full bg-success-soft px-2.5 py-0.5 text-xs font-bold text-success">
                                                Completato 100%
                                            </span>
                                            @if ($plan['average_quiz_score'] !== null)
                                                <span class="text-xs font-bold text-ink tabular-nums">
                                                    Media quiz {{ number_format($plan['average_quiz_score'], 0) }}%
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="font-display text-[15px] leading-snug font-extrabold text-ink">{{ $plan['title'] }}</h3>
                                        <p class="mt-1 text-xs text-muted tabular-nums">
                                            {{ $plan['course_name'] }} &middot; {{ $plan['completed_items'] }}/{{ $plan['total_items'] }} file
                                        </p>
                                    </div>
                                    <div class="mt-2">
                                        <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-bold text-brand hover:underline">
                                            Rivedi il piano
                                            <x-ui.icon name="arrow-right" :size="14" />
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Avanzamento per insegnamento (indicatore grafico RF-3.4 / RNF-4.3) --}}
                <section aria-label="Avanzamento per insegnamento">
                    <x-ui.section-title title="I miei insegnamenti" :to="route('materials.subjects')" link="Tutte le materie" />

                    @if ($courseBreakdown !== [])
                        <x-ui.panel class="space-y-4 p-5">
                            @foreach ($courseBreakdown as $course)
                                @php
                                    $courseCompletion = (int) round($course['average_completion']);
                                @endphp
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <a href="{{ route('materials.subject', $course['course_id']) }}" class="font-display font-extrabold text-ink hover:text-brand hover:underline">
                                                {{ $course['name'] }}
                                            </a>
                                            <span class="ml-1.5 text-xs text-muted tabular-nums">
                                                ({{ $course['code'] }} · {{ $course['credits'] }} CFU)
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 text-xs font-bold tabular-nums">
                                            @if ($course['average_quiz_score'] !== null)
                                                <span class="text-success">Quiz {{ number_format($course['average_quiz_score'], 0) }}%</span>
                                            @endif
                                            <span class="text-muted">{{ $course['completed_items'] }}/{{ $course['total_items'] }} file</span>
                                            <span class="min-w-10 text-right text-brand">{{ $courseCompletion }}%</span>
                                        </div>
                                    </div>
                                    <x-ui.progress-bar :value="$courseCompletion" :label="'Avanzamento ' . $course['name']" />
                                </div>
                            @endforeach
                        </x-ui.panel>
                    @else
                        <x-ui.panel class="p-5 text-sm text-muted">
                            Non risultano ancora insegnamenti attivi sul tuo profilo.
                        </x-ui.panel>
                    @endif
                </section>

                {{-- Piani suggeriti dai propri corsi --}}
                @if ($availablePlans !== [])
                    <section>
                        <x-ui.section-title title="Piani consigliati nei tuoi corsi" />
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($availablePlans as $plan)
                                <article class="flex flex-col justify-between rounded-2xl border border-line bg-panel p-4">
                                    <div>
                                        <span class="inline-flex items-center rounded-full bg-surface px-2.5 py-0.5 text-xs font-bold text-muted">
                                            {{ $plan['course_code'] }} · {{ $plan['course_name'] }}
                                        </span>
                                        <h3 class="mt-2 font-display text-[15px] leading-snug font-extrabold text-ink">{{ $plan['title'] }}</h3>
                                        <p class="mt-1 text-xs text-muted tabular-nums">
                                            Di {{ $plan['author_name'] }} &middot; {{ $plan['items_count'] }} file
                                        </p>
                                    </div>
                                    <div class="mt-2">
                                        <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-bold text-brand hover:underline">
                                            Avvia piano
                                            <x-ui.icon name="arrow-right" :size="14" />
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            {{-- Colonna destra: Grafico andamento quiz + Prossimi ripassi --}}
            <div class="space-y-6">
                <section id="andamento-quiz" class="scroll-mt-24">
                    <x-ui.section-title title="Andamento quiz" />
                    <x-ui.panel class="p-5">
                        @if ($recentAttempts !== [])
                            @php
                                $chartAttempts = array_reverse($recentAttempts);
                            @endphp
                            <div class="mb-4" role="img" aria-label="Grafico punteggi degli ultimi tentativi quiz">
                                <div class="flex gap-2">
                                    @foreach ($chartAttempts as $attempt)
                                        <div
                                            class="flex max-w-12 min-w-0 flex-1 flex-col items-center gap-1 text-xs font-bold text-muted tabular-nums"
                                            title="{{ $attempt['material_title'] }}: {{ number_format($attempt['score_percentage'], 0) }}% ({{ $attempt['passed'] ? 'Superato' : 'Da ripetere' }})"
                                        >
                                            <span>{{ (int) round($attempt['score_percentage']) }}%</span>
                                            <div class="flex h-24 w-full items-end justify-center border-b border-line">
                                                <div class="w-5 rounded-t-sm {{ $attempt['passed'] ? 'bg-success' : 'bg-danger' }} recapp-h-{{ max(2, (int) round($attempt['score_percentage'])) }}"></div>
                                            </div>
                                            <span class="{{ $attempt['passed'] ? 'text-success' : 'text-danger' }}">{{ $attempt['passed'] ? '✓' : '!' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-xs text-muted">
                                    {{ count($chartAttempts) === 1 ? 'Ultimo tentativo' : 'Ultimi '.count($chartAttempts).' tentativi' }} · ✓ superato, ! da ripetere
                                </p>
                            </div>

                            <ul class="divide-y divide-line">
                                @foreach ($recentAttempts as $attempt)
                                    <li class="flex items-center justify-between gap-3 py-2.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-ink">{{ $attempt['material_title'] }}</p>
                                            <p class="truncate text-xs text-muted tabular-nums">
                                                {{ $attempt['course_name'] }} &middot; {{ $attempt['completed_at']->timezone(config('app.timezone'))->format('d/m H:i') }}
                                            </p>
                                        </div>
                                        <div class="shrink-0 text-right tabular-nums">
                                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-extrabold {{ $attempt['passed'] ? 'bg-success-soft text-success' : 'bg-danger-soft text-danger' }}">
                                                <span aria-hidden="true">{{ $attempt['passed'] ? '✓' : '!' }}</span>
                                                <span>{{ number_format($attempt['score_percentage'], 0) }}%</span>
                                                <span class="sr-only">{{ $attempt['passed'] ? 'Superato' : 'Da ripetere' }}</span>
                                            </span>
                                            <p class="mt-0.5 text-xs text-muted">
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

                        <a href="{{ route('identity.profile') }}" class="mt-3 flex min-h-11 items-center justify-center gap-2 border-t border-line font-bold text-brand hover:underline">
                            Vai al profilo completo
                            <x-ui.icon name="arrow-right" :size="16" />
                        </a>
                    </x-ui.panel>
                </section>

                @if ($upcomingReviews !== [])
                    <section>
                        <x-ui.section-title title="Prossimi ripassi programmati" />
                        <x-ui.panel class="divide-y divide-line px-4 py-1">
                            @foreach ($upcomingReviews as $review)
                                <div class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-ink">{{ $review['item_title'] }}</p>
                                        <p class="truncate text-xs text-muted">{{ $review['plan_title'] }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-brand-soft px-2.5 py-1 text-xs font-bold text-brand tabular-nums">
                                        {{ $review['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y') }}
                                    </span>
                                </div>
                            @endforeach
                        </x-ui.panel>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
