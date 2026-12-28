@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $firstReview = $dueReviews[0] ?? null;
        $nextPlan = $inProgressPlans[0] ?? null;
        // The notebooks to open next, on top of the pile the first one.
        $desk = collect([...$dueReviews, ...$inProgressPlans])
            ->map(static fn (array $entry): array => ['id' => $entry['course_id'], 'name' => $entry['course_name']])
            ->concat(array_map(static fn (array $course): array => ['id' => $course['course_id'], 'name' => $course['name']], $courseBreakdown))
            ->unique('id')
            ->take(3)
            ->reverse();
    @endphp

    <div class="space-y-6">
        {{-- Hero di benvenuto --}}
        <div class="recapp-squared relative isolate overflow-hidden rounded-3xl border border-brand/20 bg-brand-soft px-5 py-6 sm:px-8 lg:px-10 lg:py-9">
            @if ($desk->isNotEmpty())
                <div aria-hidden="true" class="recapp-desk max-sm:hidden">
                    @foreach ($desk as $course)
                        <x-recapp.course-cover :id="$course['id']" :name="$course['name']">
                            <p class="line-clamp-3 font-display text-[13px] leading-tight font-extrabold tracking-[-.02em]">{{ $course['name'] }}</p>
                        </x-recapp.course-cover>
                    @endforeach
                </div>
            @endif

            <div class="relative sm:max-w-[56%]">
                <h1 class="font-display text-[clamp(2rem,4vw,2.875rem)] leading-[1.08] font-extrabold tracking-[-0.035em]">
                    Ciao, {{ $firstName }}!
                </h1>
                <p class="mt-2.5 max-w-[46ch] text-base leading-relaxed">
                    @if ($firstReview !== null)
                        Hai <strong class="tabular-nums">{{ $summary['due_reviews_count'] }}</strong> {{ $summary['due_reviews_count'] === 1 ? 'ripasso' : 'ripassi' }} Spaced Retrieval da fare oggi. Il primo è «{{ $firstReview['item_title'] }}».
                    @elseif ($nextPlan !== null)
                        Oggi niente ripassi. Puoi riprendere «{{ $nextPlan['title'] }}»: {{ $nextPlan['completed_items'] }} di {{ $nextPlan['total_items'] }} file completati.
                    @else
                        Pronto per una nuova sessione di studio? Crea o avvia un piano di studio.
                    @endif
                </p>
                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    @if ($firstReview !== null)
                        <x-ui.button :href="route('study-plans.show', ['studyPlan' => $firstReview['plan_id'], 'item' => $firstReview['item_id']])">
                            Inizia i ripassi
                            <x-ui.icon name="arrow-right" :size="16" />
                        </x-ui.button>
                    @elseif ($nextPlan !== null)
                        <x-ui.button :href="route('study-plans.show', $nextPlan['plan_id'])">
                            Continua il piano
                            <x-ui.icon name="arrow-right" :size="16" />
                        </x-ui.button>
                    @endif
                    <x-ui.button :variant="$firstReview === null && $nextPlan === null ? 'primary' : 'secondary'" :href="route('study-plans.create')">
                        <x-ui.icon name="layers-3" :size="16" />
                        Crea piano di studio
                    </x-ui.button>
                    @if ($firstReview === null && $nextPlan === null)
                        <x-ui.button variant="secondary" :href="route('materials.subjects')">
                            <x-ui.icon name="book-open" :size="16" />
                            Esplora le materie
                        </x-ui.button>
                    @endif
                    <x-recapp.tutorial video="dashboard" />
                </div>
                <p class="mt-6 text-xs font-semibold text-muted tabular-nums">
                    @if ($degreeProgram !== null)
                        {{ $degreeProgram->name }} ({{ $degreeProgram->code }})<br>
                    @endif
                    Politecnico di Bari{{ $profile?->enrollment_year ? ', immatricolazione '.$profile->enrollment_year.'/'.substr((string) ($profile->enrollment_year + 1), -2) : '' }}
                </p>
            </div>
        </div>

        {{-- Indicatori principali (RF-3.4) --}}
        @php
            $filesInPlans = array_sum(array_column([...$inProgressPlans, ...$completedPlans], 'total_items'));
            $kpis = [
                ['url' => route('gamification.leaderboard'), 'label' => 'Punti', 'value' => number_format($summary['total_points'], 0, ',', '.'), 'note' => $summary['leaderboard_rank'].'° in classifica'],
                ['url' => route('identity.profile'), 'label' => 'Streak', 'value' => trans_choice(':count giorno|:count giorni', $summary['current_streak']), 'note' => 'record '.$summary['longest_streak']],
                ['url' => '#continua-a-studiare', 'label' => 'PDF completati', 'value' => $summary['completed_files_count'], 'note' => $filesInPlans > 0 ? "su {$filesInPlans} nei tuoi piani" : 'nessun piano avviato'],
                ['url' => '#andamento-quiz', 'label' => 'Quiz superati', 'value' => $summary['passed_quizzes_count'], 'note' => $summary['overall_quiz_average'] === null ? 'nessun tentativo' : 'media '.number_format($summary['overall_quiz_average'], 0).'%'],
                ['url' => route('study-plans.index'), 'label' => 'Piani seguiti', 'value' => $summary['active_plans_count'], 'note' => trans_choice(':count concluso|:count conclusi', $summary['completed_plans_count'])],
            ];
        @endphp
        {{-- Phones: two per row, the last one full width. Tablets: three, then two. --}}
        <x-ui.stat-strip
            :items="$kpis"
            role="group"
            aria-label="Indicatori di apprendimento"
            class="grid-cols-2 sm:grid-cols-6 xl:grid-cols-5"
            cell="last:col-span-2 sm:col-span-2 sm:nth-[n+4]:col-span-3 xl:col-span-1 xl:nth-[n+4]:col-span-1"
        />

        {{-- Two columns on wide screens. On phones the order is the one of the code: what to do today comes first. --}}
        <div class="grid grid-cols-1 items-start gap-x-6 gap-y-7 min-[1110px]:grid-cols-[minmax(0,1.9fr)_minmax(310px,1fr)] min-[1110px]:grid-rows-[auto_1fr]">
            <div class="min-w-0 space-y-7">
                @if ($dueReviews !== [])
                    <section id="ripassi-in-scadenza" class="scroll-mt-24 rounded-2xl border border-warning/35 bg-warning-soft/45">
                        <div class="px-4 pt-4 pb-3 sm:px-5">
                            <h2 class="font-display text-xl font-extrabold tracking-[-.035em]">Ripassi Spaced Retrieval in scadenza</h2>
                            <p class="mt-0.5 text-muted">Ripeti questi quiz adesso, prima di dimenticare.</p>
                        </div>
                        <ul class="m-1.5 mt-0 divide-y divide-line rounded-[9px] bg-panel">
                            @foreach ($dueReviews as $review)
                                @php
                                    $daysLate = (int) $review['next_review_date']->startOfDay()->diffInDays(today());
                                @endphp
                                <li class="flex flex-wrap items-center gap-x-4 gap-y-3 p-3.5">
                                    <x-recapp.course-tile :id="$review['course_id']" :name="$review['course_name']" />
                                    <div class="min-w-0 flex-[1_1_13rem]">
                                        <h3 class="font-display text-base leading-snug font-extrabold tracking-[-.015em]">{{ $review['item_title'] }}</h3>
                                        <p class="mt-0.5 text-xs text-muted">{{ $review['course_name'] }}, {{ $review['plan_title'] }}</p>
                                        <p class="mt-1 text-xs font-semibold text-warning tabular-nums">
                                            {{ $daysLate === 0 ? 'Previsto per oggi' : 'In ritardo di '.trans_choice(':count giorno|:count giorni', $daysLate) }}@if ($review['consecutive_quiz_passes'] > 0)<span class="font-normal text-muted">, {{ $review['consecutive_quiz_passes'] === 1 ? 'superato una volta' : 'superato '.$review['consecutive_quiz_passes'].' volte di fila' }}</span>@endif
                                        </p>
                                    </div>
                                    <x-ui.button :variant="$loop->first ? 'primary' : 'soft'" :href="route('study-plans.show', ['studyPlan' => $review['plan_id'], 'item' => $review['item_id']])" aria-label="Ripassa {{ $review['item_title'] }}" class="max-sm:ml-[58px]">
                                        Ripassa
                                    </x-ui.button>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section id="continua-a-studiare" class="scroll-mt-24">
                    <x-ui.section-title title="Continua a studiare" :to="route('study-plans.index')" link="Tutti i piani di studio" />

                    @if ($inProgressPlans !== [])
                        <ul class="divide-y divide-line rounded-2xl border border-line bg-panel">
                            @foreach ($inProgressPlans as $plan)
                                <li class="flex flex-wrap items-center gap-x-4 gap-y-3 p-4 sm:px-5">
                                    <x-recapp.course-tile :id="$plan['course_id']" :name="$plan['course_name']" class="self-start" />
                                    <div class="min-w-0 flex-[1_1_13rem]">
                                        <h3 class="font-display text-base leading-snug font-extrabold tracking-[-.015em]">{{ $plan['title'] }}</h3>
                                        <p class="mt-0.5 text-xs text-muted">{{ $plan['course_name'] }}, di {{ $plan['author_name'] }}</p>
                                        <div class="mt-2.5 flex items-center gap-3">
                                            <x-ui.progress-bar :value="$plan['completion_percentage']" :steps="$plan['total_items']" :label="'Avanzamento '.$plan['title']" :course="$plan['course_id']" class="max-w-72 flex-1" />
                                            <span class="text-xs font-semibold text-muted tabular-nums">{{ $plan['completed_items'] }} di {{ $plan['total_items'] }} file</span>
                                        </div>
                                        @if ($plan['average_quiz_score'] !== null || $plan['next_review_date'] !== null)
                                            <p class="mt-1.5 text-xs text-muted tabular-nums">
                                                {{ collect([
                                                    $plan['average_quiz_score'] !== null ? 'Media quiz '.number_format($plan['average_quiz_score'], 0).'%' : null,
                                                    $plan['next_review_date'] !== null ? 'prossimo ripasso '.($plan['next_review_date']->startOfDay()->lessThanOrEqualTo(today()) ? 'oggi' : 'il '.$plan['next_review_date']->isoFormat('D MMMM')) : null,
                                                ])->filter()->pipe(static fn ($facts) => \Illuminate\Support\Str::ucfirst($facts->implode(', '))) }}
                                            </p>
                                        @endif
                                    </div>
                                    <x-ui.button variant="soft" :href="route('study-plans.show', $plan['plan_id'])" aria-label="Continua {{ $plan['title'] }}" class="max-sm:ml-[58px]">
                                        Continua
                                    </x-ui.button>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-ui.empty icon="layers-3" title="Nessun piano in corso" description="Crea il tuo primo piano di studio oppure avvia uno dei percorsi disponibili nei tuoi insegnamenti.">
                            <x-slot:action>
                                <x-ui.button variant="soft" :href="route('study-plans.create')">Crea piano di studio</x-ui.button>
                            </x-slot:action>
                        </x-ui.empty>
                    @endif
                </section>
            </div>

            {{-- Seconda colonna: oggi, calendario, andamento --}}
            <div class="min-w-0 space-y-7 min-[1110px]:row-span-2">
                {{-- Missioni giornaliere di oggi (RF-6.6) --}}
                @if (! empty($dailyMissions['missions']))
                    <section>
                        <x-ui.section-title title="Missioni di oggi" :to="route('gamification.badges')" link="Tutti i badge" />
                        <x-ui.panel class="divide-y divide-line overflow-hidden">
                            <ul class="grid gap-4 p-4 sm:p-5">
                                @foreach ($dailyMissions['missions'] as $mission)
                                    <x-recapp.mission :$mission />
                                @endforeach
                                <li class="text-xs text-muted tabular-nums">
                                    {{ $dailyMissions['completed_count'] === $dailyMissions['total_count'] ? 'Tutte completate:' : 'Completandole tutte:' }} +{{ $dailyMissions['all_completed_bonus'] }} punti in più.
                                </li>
                            </ul>

                            @if ($nextBadge !== null)
                                <a href="{{ route('gamification.badges') }}#{{ $nextBadge['slug'] }}" class="recapp-row group flex items-center gap-3.5 p-4 sm:px-5">
                                    <x-recapp.badge-pin :badge="$nextBadge" :size="56" raw />
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-bold group-hover:text-brand">Prossimo badge: {{ $nextBadge['name'] }}</span>
                                        <span class="block text-xs text-pretty text-muted">{{ $nextBadge['description'] }}</span>
                                        <span class="mt-2 flex items-center gap-3 text-xs font-semibold text-muted tabular-nums">
                                            <x-ui.progress-bar :value="$nextBadge['progress_percent']" :label="'Avanzamento badge '.$nextBadge['name']" class="flex-1" />
                                            {{ $nextBadge['progress_current'] }} di {{ $nextBadge['progress_target'] }}
                                        </span>
                                    </span>
                                </a>
                            @endif
                        </x-ui.panel>
                    </section>
                @endif

                @if ($upcomingReviews !== [])
                    <section>
                        <x-ui.section-title title="Prossimi ripassi programmati" />
                        <x-ui.panel class="divide-y divide-line overflow-hidden">
                            <ol class="grid grid-cols-7 gap-1 p-3 text-center tabular-nums sm:p-4">
                                @foreach ($reviewCalendar as $day)
                                    <li
                                        class="grid content-start justify-items-center gap-0.5"
                                        @if ($day['reviews_count'] > 0) title="{{ trans_choice(':count ripasso|:count ripassi', $day['reviews_count']) }}" @endif
                                    >
                                        @if ($loop->index < 7)
                                            <span class="text-[11px] text-muted">{{ $day['date']->isoFormat('ddd') }}</span>
                                        @endif
                                        <span class="grid h-10 w-full max-w-11 content-center justify-items-center gap-1 rounded-lg {{ $day['reviews_count'] > 0 ? 'bg-brand-soft font-bold text-brand-ink' : 'text-muted' }} {{ $loop->first ? 'ring-2 ring-brand/60' : '' }}">
                                            <span class="leading-none">{{ $day['date']->day }}</span>
                                            @if ($day['reviews_count'] > 0)
                                                <span aria-hidden="true" class="flex gap-0.5">
                                                    @for ($dot = 0; $dot < min(4, $day['reviews_count']); $dot++)
                                                        <span class="size-1 rounded-full bg-brand"></span>
                                                    @endfor
                                                </span>
                                                <span class="sr-only">{{ trans_choice(':count ripasso|:count ripassi', $day['reviews_count']) }}</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                            <ul class="divide-y divide-line">
                                @foreach ($upcomingReviews as $review)
                                    <li>
                                        <a href="{{ route('study-plans.show', ['studyPlan' => $review['plan_id'], 'item' => $review['item_id']]) }}" class="recapp-row group flex items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
                                            <span class="min-w-0">
                                                <span class="block truncate font-bold group-hover:text-brand">{{ $review['item_title'] }}</span>
                                                <span class="block truncate text-xs text-muted">{{ $review['plan_title'] }}</span>
                                            </span>
                                            <time datetime="{{ $review['next_review_date']->toDateString() }}" class="shrink-0 text-xs font-semibold text-muted tabular-nums">{{ $review['next_review_date']->isoFormat('ddd D MMM') }}</time>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </x-ui.panel>
                    </section>
                @endif

                <section id="andamento-quiz" class="scroll-mt-24">
                    <x-ui.section-title title="Andamento quiz" />
                    <x-ui.panel class="overflow-hidden">
                        @if ($recentAttempts !== [])
                            @php
                                $chartAttempts = array_reverse($recentAttempts);
                                $thresholds = array_unique(array_column($recentAttempts, 'pass_threshold_percent'));
                            @endphp
                            {{-- The list below says the same things in words. --}}
                            <div aria-hidden="true" class="p-4 pb-3 text-xs text-muted tabular-nums sm:p-5 sm:pb-3">
                                <div class="flex h-34 border-b border-line pt-6">
                                    @foreach ($chartAttempts as $attempt)
                                        @php
                                            $score = (int) round($attempt['score_percentage']);
                                        @endphp
                                        <div class="group relative h-full max-w-16 flex-1" title="{{ $attempt['material_title'] }}, {{ $attempt['completed_at']->isoFormat('D MMMM') }}">
                                            <div class="absolute inset-x-0 bottom-0 mx-auto w-5 rounded-t transition-opacity group-hover:opacity-80 {{ $attempt['passed'] ? 'bg-chart' : 'bg-chart-miss' }} recapp-h-{{ max(2, $score) }}">
                                                <span class="absolute bottom-full left-1/2 mb-1 -translate-x-1/2 font-bold whitespace-nowrap text-ink {{ $loop->last ? '' : 'opacity-0 group-hover:opacity-100' }}">{{ $score }}%</span>
                                            </div>
                                            <div class="pointer-events-none absolute inset-x-0 bottom-0 border-t-[1.5px] border-dashed border-muted recapp-h-{{ (int) round($attempt['pass_threshold_percent']) }}"></div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mt-1.5 flex justify-between gap-3">
                                    <span>{{ $chartAttempts[0]['completed_at']->isoFormat('D MMM') }}</span>
                                    <span class="flex items-center gap-1.5">
                                        <span class="w-5 border-t-[1.5px] border-dashed border-muted"></span>
                                        {{ count($thresholds) === 1 ? 'soglia '.number_format((float) reset($thresholds), 0).'%' : 'soglia di ogni quiz' }}
                                    </span>
                                    @if (count($chartAttempts) > 1)
                                        <span>{{ end($chartAttempts)['completed_at']->isoFormat('D MMM') }}</span>
                                    @endif
                                </div>
                            </div>

                            @foreach (array_chunk($recentAttempts, 4) as $attempts)
                                @if (! $loop->first)
                                    <details class="group border-t border-line">
                                        <summary class="recapp-row flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 px-4 font-bold text-brand sm:px-5 [&::-webkit-details-marker]:hidden">
                                            Tentativi precedenti
                                            <x-ui.icon name="chevron-down" :size="16" class="transition-transform group-open:rotate-180" />
                                        </summary>
                                @endif
                                <ul class="divide-y divide-line border-t border-line">
                                    @foreach ($attempts as $attempt)
                                        <li class="flex items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
                                            <div class="min-w-0">
                                                <p class="truncate font-bold">{{ $attempt['material_title'] }}</p>
                                                <p class="truncate text-xs text-muted tabular-nums">
                                                    {{ $attempt['completed_at']->isoFormat('D MMM') }}, {{ $attempt['correct_answers'] }} su {{ $attempt['total_questions'] }} giuste
                                                </p>
                                            </div>
                                            <x-ui.pill :tone="$attempt['passed'] ? 'teal' : 'danger'" class="shrink-0 tabular-nums">
                                                <span aria-hidden="true">{{ $attempt['passed'] ? '✓' : '!' }}</span>
                                                {{ number_format($attempt['score_percentage'], 0) }}%
                                                <span class="sr-only">{{ $attempt['passed'] ? 'Superato' : 'Da ripetere' }}</span>
                                            </x-ui.pill>
                                        </li>
                                    @endforeach
                                </ul>
                                @if (! $loop->first)
                                    </details>
                                @endif
                            @endforeach
                        @else
                            <p class="p-5 text-muted">
                                Nessun tentativo quiz completato finora. Completa un quiz in un piano di studio per visualizzare il grafico di andamento.
                            </p>
                        @endif
                    </x-ui.panel>
                </section>
            </div>

            <div class="min-w-0 space-y-7">
                {{-- Avanzamento per insegnamento (indicatore grafico RF-3.4 / RNF-4.3) --}}
                <section aria-label="Avanzamento per insegnamento">
                    <x-ui.section-title title="I miei insegnamenti" :to="route('materials.subjects')" link="Tutte le materie" />

                    @if ($courseBreakdown !== [])
                        @php
                            // The ones being studied come first: in the third year a student follows more than twenty.
                            $courseList = collect($courseBreakdown)->sortByDesc(static fn (array $course): bool => $course['total_items'] > 0)->values();
                            $courseParts = $courseList->count() > 10 ? [$courseList->take(8), $courseList->skip(8)] : [$courseList];
                        @endphp
                        <x-ui.panel class="overflow-hidden">
                            @foreach ($courseParts as $part)
                            @if (! $loop->first)
                                <details class="group/more border-t border-line">
                                    <summary class="recapp-row flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 px-4 font-bold text-brand sm:px-5 [&::-webkit-details-marker]:hidden">
                                        Altri {{ $part->count() }} insegnamenti
                                        <x-ui.icon name="chevron-down" :size="16" class="transition-transform group-open/more:rotate-180" />
                                    </summary>
                            @endif
                            <div class="grid p-1.5 sm:grid-cols-2">
                            @foreach ($part as $course)
                                <a href="{{ route('materials.subject', $course['course_id']) }}" class="recapp-row group flex min-w-0 items-center gap-3.5 rounded-[9px] p-2.5 sm:px-3">
                                    <x-recapp.course-tile :id="$course['course_id']" :name="$course['name']" />
                                    <span class="min-w-0 flex-1">
                                        <span class="line-clamp-2 leading-snug font-bold text-balance group-hover:text-brand">{{ $course['name'] }}</span>
                                        @if ($course['total_items'] > 0)
                                            <span class="mt-1.5 flex items-center gap-2.5 text-xs text-muted tabular-nums">
                                                <x-ui.progress-bar :value="$course['average_completion']" :label="'Avanzamento '.$course['name']" :course="$course['course_id']" class="max-w-36 flex-1" />
                                                {{ $course['completed_items'] }} di {{ $course['total_items'] }} file
                                            </span>
                                        @else
                                            <span class="mt-0.5 block text-xs text-muted">Nessun piano avviato</span>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                            </div>
                            @if (! $loop->first)
                                </details>
                            @endif
                            @endforeach
                        </x-ui.panel>
                    @else
                        <x-ui.empty icon="book-open" title="Nessun insegnamento" description="Iscriviti ai corsi che segui: qui vedrai a che punto sei in ognuno.">
                            <x-slot:action>
                                <x-ui.button variant="soft" :href="route('materials.subjects')">Scegli i corsi</x-ui.button>
                            </x-slot:action>
                        </x-ui.empty>
                    @endif
                </section>

                {{-- Piani suggeriti dai propri corsi --}}
                @if ($availablePlans !== [])
                    <section>
                        <x-ui.section-title title="Piani consigliati nei tuoi corsi" />
                        <ul class="grid gap-3 sm:grid-cols-2">
                            @foreach ($availablePlans as $plan)
                                <li>
                                    <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="recapp-row group flex h-full items-start gap-3.5 rounded-2xl border border-line bg-panel p-4 hover:border-brand/50">
                                        <x-recapp.course-tile :id="$plan['course_id']" :name="$plan['course_name']" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-display text-base leading-snug font-extrabold tracking-[-.015em] group-hover:text-brand">{{ $plan['title'] }}</span>
                                            <span class="mt-1 block text-xs text-pretty text-muted tabular-nums">{{ $plan['course_name'] }}, {{ $plan['items_count'] }} file, di {{ $plan['author_name'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                {{-- Piani completati --}}
                @if ($completedPlans !== [])
                    <section>
                        <x-ui.section-title title="Piani completati" />
                        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel">
                            @foreach ($completedPlans as $plan)
                                <li>
                                    <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="recapp-row group flex items-center gap-4 px-4 py-3.5 sm:px-5">
                                        <x-recapp.course-tile :id="$plan['course_id']" :name="$plan['course_name']" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-display text-base leading-snug font-extrabold tracking-[-.015em] group-hover:text-brand">{{ $plan['title'] }}</span>
                                            <span class="mt-0.5 block text-xs text-muted tabular-nums">
                                                {{ $plan['course_name'] }}@if ($plan['average_quiz_score'] !== null), media quiz {{ number_format($plan['average_quiz_score'], 0) }}%@endif
                                            </span>
                                        </span>
                                        <x-ui.pill tone="teal" class="max-sm:hidden"><x-ui.icon name="check" :size="13" /> Completato</x-ui.pill>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
