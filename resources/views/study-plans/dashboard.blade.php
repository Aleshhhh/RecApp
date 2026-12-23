@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6 lg:space-y-[25px]">
        {{-- Hero di benvenuto --}}
        <div class="relative isolate overflow-hidden rounded-[22px] border border-[#dedafb] bg-[#eeecff] px-5 py-6 sm:px-8 lg:px-9 lg:py-[27px]">
            <x-ui.study-art />
            <div class="relative max-w-[60ch] sm:max-w-[58%]">
                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[#dcd5fc] bg-white/85 px-3 py-1 text-xs font-extrabold tracking-[.09em] text-brand uppercase">
                    <x-ui.icon name="sparkles" :size="13" />
                    Il tuo spazio di studio
                </div>
                <h1 class="font-display text-[clamp(2rem,4vw,3rem)] leading-[1.08] font-extrabold tracking-[-.06em]">
                    Ciao, {{ $firstName }}!
                </h1>
                <p class="mt-2.5 text-[15px] text-[#454665]">
                    @if ($summary['due_reviews_count'] > 0)
                        Hai <strong>{{ $summary['due_reviews_count'] }}</strong> {{ $summary['due_reviews_count'] === 1 ? 'ripasso Spaced Retrieval in scadenza' : 'ripassi Spaced Retrieval in scadenza' }} oggi.
                    @elseif ($inProgressPlans !== [])
                        Continua il tuo percorso di apprendimento attivo e consolida i tuoi risultati.
                    @else
                        Pronto per una nuova sessione di studio? Crea o avvia un piano di studio.
                    @endif
                </p>
                <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 font-bold text-[#494177]">
                    <span class="flex items-center gap-2">
                        <x-ui.icon name="graduation-cap" :size="19" />
                        <span>Politecnico di Bari</span>
                    </span>
                    @if ($degreeProgram !== null)
                        <span class="hidden h-4 w-px bg-[#c7bfeb] xl:block"></span>
                        <span class="flex items-center gap-2">
                            <x-ui.icon name="book-open" :size="16" />
                            <span>{{ $degreeProgram->name }} ({{ $degreeProgram->code }})</span>
                        </span>
                    @endif
                    @if ($profile?->enrollment_year)
                        <span class="flex items-center gap-2">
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
        <section aria-label="Indicatori di apprendimento" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5 xl:gap-4">
            <a href="{{ route('identity.profile') }}" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#eeebff] text-[#4e3cc0]">
                    <x-ui.icon name="zap" :size="20" :stroke-width="1.9" />
                </span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight">
                        {{ number_format($summary['total_points'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1.5 leading-tight text-muted">Punti · Streak {{ $summary['current_streak'] }}g</p>
                </div>
            </a>

            <a href="#continua-a-studiare" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#e8f1ff] text-[#2459a6]">
                    <x-ui.icon name="file-text" :size="20" :stroke-width="1.9" />
                </span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight">
                        {{ $summary['completed_files_count'] }}
                    </p>
                    <p class="mt-1.5 leading-tight text-muted">PDF completati</p>
                </div>
            </a>

            <a href="#andamento-quiz" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#dff6ef] text-[#146b56]">
                    <x-ui.icon name="circle-help" :size="20" :stroke-width="1.9" />
                </span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight">
                        {{ $summary['passed_quizzes_count'] }}
                    </p>
                    <p class="mt-1.5 leading-tight text-muted">
                        Quiz superati
                        @if ($summary['overall_quiz_average'] !== null)
                            · {{ number_format($summary['overall_quiz_average'], 0) }}%
                        @endif
                    </p>
                </div>
            </a>

            <a href="#continua-a-studiare" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#fde9f3] text-[#9b3967]">
                    <x-ui.icon name="layers-3" :size="20" :stroke-width="1.9" />
                </span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight">
                        {{ $summary['active_plans_count'] }}
                    </p>
                    <p class="mt-1.5 leading-tight text-muted">
                        Piani seguiti ({{ $summary['completed_plans_count'] }} conclusi)
                    </p>
                </div>
            </a>

            <a href="{{ $summary['due_reviews_count'] > 0 ? '#ripassi-in-scadenza' : route('gamification.leaderboard') }}" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl {{ $summary['due_reviews_count'] > 0 ? 'bg-[#fff0db] text-[#8e4c13]' : 'bg-[#fff0db] text-[#8e4c13]' }}">
                    <x-ui.icon name="{{ $summary['due_reviews_count'] > 0 ? 'clock-3' : 'trophy' }}" :size="20" :stroke-width="1.9" />
                </span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight">
                        @if ($summary['due_reviews_count'] > 0)
                            {{ $summary['due_reviews_count'] }}
                        @else
                            #{{ $summary['leaderboard_rank'] }}
                        @endif
                    </p>
                    <p class="mt-1.5 leading-tight text-muted">
                        {{ $summary['due_reviews_count'] > 0 ? 'Ripassi in scadenza' : 'In classifica' }}
                    </p>
                </div>
            </a>
        </section>

        {{-- Ripassi Spaced Retrieval in scadenza --}}
        @if ($dueReviews !== [])
            <section id="ripassi-in-scadenza" class="scroll-mt-24 rounded-2xl border border-[#f5d5a7] bg-[#fffaf2] p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#ffecd1] text-[#8e4c13]">
                            <x-ui.icon name="clock-3" :size="18" />
                        </span>
                        <div>
                            <h2 class="font-display text-lg font-extrabold text-ink">Ripassi Spaced Retrieval in scadenza</h2>
                            <p class="text-xs text-muted">Ripeti questi quiz per consolidare la memoria a lungo termine.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-[#ffecd1] px-3 py-1 text-xs font-extrabold text-[#8e4c13]">
                        {{ count($dueReviews) }} {{ count($dueReviews) === 1 ? 'da ripassare' : 'da ripassare' }}
                    </span>
                </div>

                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($dueReviews as $review)
                        <article class="flex items-center justify-between gap-3 rounded-xl border border-[#f2dec0] bg-white p-3.5">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#8e4c13]">{{ $review['course_name'] }} &middot; {{ $review['plan_title'] }}</p>
                                <h3 class="truncate font-display text-[15px] font-extrabold text-ink">{{ $review['item_title'] }}</h3>
                                <p class="mt-0.5 text-xs text-muted">
                                    Previsto: {{ $review['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                    &middot; Superamenti consecutivi: {{ $review['consecutive_quiz_passes'] }}
                                </p>
                            </div>
                            <a href="{{ route('study-plans.show', $review['plan_id']) }}" class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-xl bg-[#8e4c13] px-3.5 text-xs font-bold text-white hover:opacity-90">
                                Ripassa
                                <x-ui.icon name="arrow-right" :size="14" />
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid items-start gap-6 min-[1110px]:grid-cols-[minmax(0,1.9fr)_minmax(310px,1fr)]">
            <div class="space-y-6">
                {{-- Continua a studiare --}}
                <section id="continua-a-studiare" class="scroll-mt-24">
                    <x-ui.section-title title="Continua a studiare" :to="route('study-plans.create')" link="Nuovo piano di studio" />

                    @if ($inProgressPlans !== [])
                        <div class="grid gap-3">
                            @foreach ($inProgressPlans as $plan)
                                <article class="min-w-0 rounded-2xl border border-line bg-white p-4 sm:px-[18px]">
                                    <div class="flex flex-wrap items-start gap-3 sm:flex-nowrap">
                                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#eeebff] text-[#4e3cc0]">
                                            <x-ui.icon name="layers-3" :size="20" />
                                        </span>
                                        <div class="min-w-[160px] flex-1">
                                            <div class="mb-1.5 flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center rounded-full bg-[#eeebff] px-2.5 py-0.5 text-xs font-bold text-[#4e3cc0]">
                                                    {{ $plan['course_code'] }} · {{ $plan['course_name'] }}
                                                </span>
                                                @if ($plan['spaced_retrieval_enabled'])
                                                    <span class="inline-flex items-center rounded-full bg-[#dff6ef] px-2.5 py-0.5 text-xs font-bold text-[#146b56]">
                                                        Spaced Retrieval
                                                    </span>
                                                @endif
                                            </div>
                                            <h3 class="font-display text-[16px] leading-tight font-extrabold tracking-[-.02em]">
                                                {{ $plan['title'] }}
                                            </h3>
                                            <p class="mt-1.5 text-xs text-muted">
                                                Di {{ $plan['author_name'] }}
                                                &middot; {{ $plan['completed_items'] }}/{{ $plan['total_items'] }} file completati
                                                @if ($plan['average_quiz_score'] !== null)
                                                    &middot; Media quiz {{ number_format($plan['average_quiz_score'], 0) }}%
                                                @endif
                                                @if ($plan['next_review_date'] !== null)
                                                    &middot; Prossimo ripasso {{ $plan['next_review_date']->timezone(config('app.timezone'))->format('d/m/Y') }}
                                                @endif
                                            </p>
                                        </div>
                                        <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="flex min-h-11 items-center gap-2 rounded-xl bg-[#eeecff] px-3.5 font-bold text-brand hover:bg-[#e2ddff] sm:self-center">
                                            Continua
                                            <x-ui.icon name="arrow-right" :size="16" />
                                        </a>
                                    </div>
                                    <div class="mt-3 flex items-center gap-3">
                                        <div class="flex-1">
                                            <x-ui.progress-bar :value="(int) round($plan['completion_percentage'])" />
                                        </div>
                                        <span class="min-w-10 text-right font-bold text-brand">
                                            {{ (int) round($plan['completion_percentage']) }}%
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
                                <article class="flex flex-col justify-between rounded-2xl border border-[#c8ebdf] bg-white p-4">
                                    <div>
                                        <div class="mb-1.5 flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center rounded-full bg-[#dff6ef] px-2.5 py-0.5 text-xs font-bold text-[#146b56]">
                                                Completato 100%
                                            </span>
                                            @if ($plan['average_quiz_score'] !== null)
                                                <span class="text-xs font-bold text-ink">
                                                    Media quiz {{ number_format($plan['average_quiz_score'], 0) }}%
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="font-display text-[15px] font-extrabold text-ink">{{ $plan['title'] }}</h3>
                                        <p class="mt-1 text-xs text-muted">
                                            {{ $plan['course_name'] }} &middot; {{ $plan['completed_items'] }}/{{ $plan['total_items'] }} file
                                        </p>
                                    </div>
                                    <div class="mt-3">
                                        <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="text-xs font-bold text-brand hover:underline">
                                            Riapri per ripasso →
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
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="font-display font-extrabold text-ink">{{ $course['name'] }}</span>
                                            <span class="ml-1.5 text-xs text-muted">
                                                ({{ $course['code'] }} · {{ $course['credits'] }} CFU)
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 text-xs font-bold">
                                            @if ($course['average_quiz_score'] !== null)
                                                <span class="text-[#146b56]">Quiz {{ number_format($course['average_quiz_score'], 0) }}%</span>
                                            @endif
                                            <span class="text-muted">{{ $course['completed_items'] }}/{{ $course['total_items'] }} file</span>
                                            <span class="min-w-10 text-right text-brand">{{ (int) round($course['average_completion']) }}%</span>
                                        </div>
                                    </div>
                                    <x-ui.progress-bar :value="(int) round($course['average_completion'])" />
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
                                <article class="flex flex-col justify-between rounded-2xl border border-line bg-white p-4">
                                    <div>
                                        <span class="inline-flex items-center rounded-full bg-surface px-2.5 py-0.5 text-xs font-bold text-muted">
                                            {{ $plan['course_code'] }} · {{ $plan['course_name'] }}
                                        </span>
                                        <h3 class="mt-2 font-display text-[15px] font-extrabold text-ink">{{ $plan['title'] }}</h3>
                                        <p class="mt-1 text-xs text-muted">
                                            Di {{ $plan['author_name'] }} &middot; {{ $plan['items_count'] }} file
                                        </p>
                                    </div>
                                    <div class="mt-3">
                                        <a href="{{ route('study-plans.show', $plan['plan_id']) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline">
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
                                <div class="flex h-32 items-end gap-2 border-b border-line pb-2">
                                    @foreach ($chartAttempts as $attempt)
                                        @php
                                            $barHeight = max(8, (int) round($attempt['score_percentage']));
                                        @endphp
                                        <div class="flex flex-1 flex-col items-center gap-1">
                                            <span class="text-[10px] font-bold text-muted">{{ (int) round($attempt['score_percentage']) }}%</span>
                                            <div class="flex h-24 w-full items-end justify-center rounded-t-lg bg-surface">
                                                <div
                                                    class="w-full rounded-t-lg {{ $attempt['passed'] ? 'bg-[#146b56]' : 'bg-[#c94a4a]' }}"
                                                    style="height: {{ $barHeight }}%"
                                                    title="{{ $attempt['material_title'] }}: {{ number_format($attempt['score_percentage'], 0) }}%"
                                                ></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-xs text-muted">
                                    Ultimi {{ count($chartAttempts) }} tentativi · Verde = superato, Rosso = da ripetere
                                </p>
                            </div>

                            <ul class="divide-y divide-line">
                                @foreach ($recentAttempts as $attempt)
                                    <li class="flex items-center justify-between gap-3 py-2.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-ink">{{ $attempt['material_title'] }}</p>
                                            <p class="truncate text-xs text-muted">
                                                {{ $attempt['course_name'] }} &middot; {{ $attempt['completed_at']->timezone(config('app.timezone'))->format('d/m H:i') }}
                                            </p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-extrabold {{ $attempt['passed'] ? 'bg-[#dff6ef] text-[#146b56]' : 'bg-[#fdecec] text-[#a32929]' }}">
                                                {{ number_format($attempt['score_percentage'], 0) }}%
                                            </span>
                                            <p class="mt-0.5 text-[11px] text-muted">
                                                {{ $attempt['correct_answers'] }}/{{ $attempt['total_questions'] }}
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm text-muted">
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
                                    <span class="shrink-0 rounded-full bg-[#eeebff] px-2.5 py-1 text-xs font-bold text-brand">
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
