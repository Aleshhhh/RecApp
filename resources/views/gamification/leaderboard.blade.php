@extends('layouts.app')

@section('title', 'Classifiche')

@section('content')
    <div class="space-y-6">
        <x-ui.title icon="trophy" :tone="8" video="leaderboard" title="Classifiche" description="Confronta i tuoi punti, i badge ottenuti e l'avanzamento nei piani di studio con gli altri studenti.">
            <x-slot:action>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" data-tour="leaderboard-badges" :href="route('gamification.badges')">
                        <x-ui.icon name="star" :size="16" />
                        I miei badge
                    </x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.title>

        {{-- Navigazione schede --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            @if ($selectedPlan !== null)
                <nav aria-label="Classifiche" class="inline-flex max-w-full flex-wrap rounded-xl border border-line bg-panel p-1">
                    <a
                        href="{{ route('gamification.leaderboard') }}"
                        @if ($activeTab === 'general') aria-current="page" @endif
                        class="recapp-row inline-flex min-h-11 items-center rounded-lg px-4 font-bold {{ $activeTab === 'general' ? 'bg-brand text-white dark:bg-indigo-600' : 'text-muted hover:text-ink' }}"
                    >
                        Generale
                    </a>
                    <a
                        href="{{ route('gamification.leaderboard.study-plan', $selectedPlan) }}"
                        @if ($activeTab === 'plan') aria-current="page" @endif
                        class="recapp-row inline-flex min-h-11 items-center rounded-lg px-4 font-bold {{ $activeTab === 'plan' ? 'bg-brand text-white dark:bg-indigo-600' : 'text-muted hover:text-ink' }}"
                    >
                        {{ \Illuminate\Support\Str::limit($selectedPlan->title, 28) }}
                    </a>
                </nav>
            @endif

            @if ($accessiblePlans->isNotEmpty())
                <form
                    method="GET"
                    action="{{ route('gamification.leaderboard') }}"
                    class="flex w-full flex-wrap items-center gap-2 sm:w-auto"
                    x-data="leaderboardPlanSelector({
                        defaultUrl: @js(route('gamification.leaderboard')),
                        initialUrl: @js($selectedPlan !== null ? route('gamification.leaderboard.study-plan', $selectedPlan) : ''),
                    })"
                    x-on:submit.prevent="navigate()"
                >
                    <div class="min-w-[220px] flex-1 sm:w-80 sm:flex-initial">
                        <x-ui.select name="plan" aria-label="Seleziona piano di studio" x-model="selectedUrl">
                            <option value="">Classifica per piano di studio…</option>
                            @foreach ($accessiblePlans as $plan)
                                <option value="{{ route('gamification.leaderboard.study-plan', $plan) }}">
                                    {{ $plan->title }} ({{ $plan->course->name ?? 'Corso' }})
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <x-ui.button type="submit" variant="secondary">Vai</x-ui.button>
                </form>
            @endif
        </div>

        @if ($activeTab === 'plan' && $selectedPlanLeaderboard !== null)
            <section aria-label="Classifica del piano di studio" class="space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
                    <div class="min-w-0 flex-[1_1_20rem]">
                        <h2 class="font-display text-2xl leading-tight font-extrabold tracking-[-.03em] text-ink">{{ $selectedPlanLeaderboard['plan_title'] }}</h2>
                        <p class="mt-1 text-muted">
                            {{ $selectedPlanLeaderboard['course_name'] }}. Conta chi segue il piano originale e chi lo ha importato.
                        </p>
                    </div>
                    <p class="font-semibold text-muted tabular-nums">{{ trans_choice(':count partecipante|:count partecipanti', $selectedPlanLeaderboard['participants_count']) }}</p>
                </div>

                @if ($selectedPlanLeaderboard['rows'] === [])
                    <x-ui.empty icon="trophy" title="Classifica ancora vuota" description="Nessuno ha ancora completato un passo o tentato un quiz di questo piano." />
                @else
                    <ol class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel tabular-nums">
                        @foreach ($selectedPlanLeaderboard['rows'] as $row)
                            @php
                                $isMe = $row['user_id'] === $currentUser->id;
                                $rowCompletion = (int) round($row['completion_percentage']);
                            @endphp
                            <li class="grid grid-cols-[2.25rem_auto_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2.5 px-4 py-3 sm:px-5 lg:grid-cols-[2.25rem_auto_minmax(0,1.2fr)_minmax(0,1fr)_7rem] {{ $isMe ? 'bg-brand-soft' : '' }}">
                                <x-recapp.rank :value="$row['rank']" />
                                <x-ui.avatar :name="$row['name']" size="size-9 text-xs" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="font-bold text-ink">{{ $row['name'] }} @if ($isMe)<x-ui.pill tone="solid" class="ml-1">Tu</x-ui.pill>@endif</p>
                                    <p class="text-xs text-muted">
                                        {{ '@' . $row['username'] }}
                                        @if ($row['is_cloned_copy'])
                                            <x-ui.pill tone="orange" class="ml-1 !py-0">Copia clonata</x-ui.pill>
                                        @else
                                            <span class="ml-1.5 max-sm:sr-only">Originale</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-3 max-lg:order-last max-lg:col-span-full">
                                    <x-ui.progress-bar :value="$rowCompletion" :label="'Avanzamento ' . $row['name']" class="flex-1" />
                                    <span class="min-w-9 text-right text-xs font-bold text-ink">{{ $rowCompletion }}%</span>
                                </div>
                                <p class="text-right text-xs text-muted">
                                    Media quiz <strong class="block text-sm text-ink">{{ $row['average_quiz_score'] !== null ? number_format($row['average_quiz_score'], 0).'%' : 'nessuna' }}</strong>
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @else
            <section aria-label="Classifica generale" class="space-y-3">
                @if ($generalLeaderboard === [])
                    <x-ui.empty icon="trophy" title="Classifica ancora vuota" description="Nessuno studente attivo presente in classifica." />
                @else
                    {{-- The first three: in the code by rank, on the podium with the winner in the middle. --}}
                    <ol class="recapp-squared relative isolate grid grid-cols-3 items-end gap-2 overflow-hidden rounded-3xl border border-brand/20 bg-brand-soft px-3 pt-7 sm:gap-4 sm:px-10 sm:pt-9 lg:px-24">
                        @foreach (array_slice($generalLeaderboard, 0, 3) as $row)
                            @php
                                $isMe = $row['user_id'] === $currentUser->id;
                                [$medal, $step, $order] = [
                                    ['recapp-medal-gold', 'h-24 sm:h-32', 'order-2'],
                                    ['recapp-medal-silver', 'h-16 sm:h-22', 'order-1'],
                                    ['recapp-medal-bronze', 'h-11 sm:h-15', 'order-3'],
                                ][$loop->index];
                            @endphp
                            <li class="{{ $order }} {{ $medal }} grid min-w-0 justify-items-center text-center">
                                <x-ui.avatar :name="$row['name']" :size="$loop->first ? 'size-16 text-xl sm:size-22 sm:text-3xl' : 'size-13 text-base sm:size-17 sm:text-xl'" class="recapp-medal-ring" aria-hidden="true" />
                                <p class="mt-3 leading-tight font-bold wrap-anywhere text-ink sm:text-base">{{ $row['name'] }}</p>
                                <p class="max-w-full truncate text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                @if ($isMe)
                                    <x-ui.pill tone="solid" class="mt-1">Tu</x-ui.pill>
                                @endif
                                <p class="mt-1.5 font-display text-lg leading-none font-extrabold tracking-[-.03em] text-ink sm:text-2xl">{{ number_format($row['total_points'], 0, ',', '.') }} <span class="text-xs font-bold tracking-normal text-muted sm:text-sm">punti</span></p>
                                <p class="mt-1.5 text-xs text-muted tabular-nums">Livello {{ $row['level'] }}@if ($row['current_streak'] > 0)<span class="max-sm:hidden">, streak {{ trans_choice(':count giorno|:count giorni', $row['current_streak']) }}</span>@endif</p>
                                <p class="mt-2 flex h-8 justify-center">
                                    @foreach (array_slice($row['badges'], 0, 3) as $badge)
                                        <x-recapp.badge-pin :badge="$badge" :size="30" :alt="$badge['name']" :title="$badge['name']" />
                                    @endforeach
                                </p>
                                <p class="recapp-podium-step mt-2 w-full pt-2 font-display text-2xl font-extrabold sm:pt-3 sm:text-4xl {{ $step }}"><span class="sr-only">Posizione </span>{{ $row['rank'] }}</p>
                            </li>
                        @endforeach
                    </ol>

                    @if (count($generalLeaderboard) > 3)
                        <ol class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-panel tabular-nums">
                            @foreach (array_slice($generalLeaderboard, 3) as $row)
                                @php
                                    $isMe = $row['user_id'] === $currentUser->id;
                                @endphp
                                <li class="grid grid-cols-[2.25rem_auto_minmax(0,1fr)_auto] items-center gap-x-3 px-4 py-2.5 sm:px-5 md:grid-cols-[2.25rem_auto_minmax(0,1.4fr)_minmax(0,1fr)_8rem_6rem] {{ $isMe ? 'bg-brand-soft' : '' }}">
                                    <x-recapp.rank :value="$row['rank']" />
                                    <x-ui.avatar :name="$row['name']" size="size-9 text-xs" aria-hidden="true" />
                                    <div class="min-w-0">
                                        <p class="font-bold text-ink">{{ $row['name'] }} @if ($isMe)<x-ui.pill tone="solid" class="ml-1">Tu</x-ui.pill>@endif</p>
                                        <p class="truncate text-xs text-muted">{{ '@' . $row['username'] }}<span class="md:hidden">, livello {{ $row['level'] }}</span></p>
                                        @if ($isMe)
                                            @php($above = $generalLeaderboard[$loop->index + 2])
                                            <p class="mt-0.5 text-xs font-semibold text-brand-ink">{{ trans_choice('{0} Stessi punti del :rank° posto|{1} Ti manca :count punto per il :rank° posto|[2,*] Ti mancano :count punti per il :rank° posto', $above['total_points'] - $row['total_points'], ['rank' => $above['rank']]) }}</p>
                                        @endif
                                    </div>
                                    <p class="flex items-center gap-1 text-xs text-muted max-md:hidden">
                                        @foreach (array_slice($row['badges'], 0, 4) as $badge)
                                            <x-recapp.badge-pin :badge="$badge" :size="32" :alt="$badge['name']" :title="$badge['name']" />
                                        @endforeach
                                        <span class="ml-1">{{ $row['badges_count'] > 4 ? 'e altri '.($row['badges_count'] - 4) : ($row['badges_count'] === 0 ? 'nessun badge' : '') }}</span>
                                    </p>
                                    <p class="text-xs text-muted max-md:hidden">
                                        Livello {{ $row['level'] }}
                                        @if ($row['current_streak'] > 0)
                                            <span class="block">streak {{ trans_choice(':count giorno|:count giorni', $row['current_streak']) }}</span>
                                        @endif
                                    </p>
                                    <p class="text-right font-display text-base font-extrabold tracking-[-.02em] text-ink">{{ number_format($row['total_points'], 0, ',', '.') }} <span class="font-sans text-xs font-semibold tracking-normal text-muted">punti</span></p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                @endif

                @if ($ownRank !== null)
                    <x-ui.panel class="flex flex-wrap items-center gap-x-4 gap-y-2 !border-brand/50 !bg-brand-soft p-4 tabular-nums">
                        <span class="font-bold text-ink">La tua posizione</span>
                        <span class="font-display text-lg font-extrabold text-brand">#{{ $ownRank }}</span>
                        <span class="min-w-0 flex-1 truncate font-bold text-ink max-sm:invisible">{{ $currentUser->name }}</span>
                        <span class="font-extrabold text-ink">{{ number_format($currentUser->total_points, 0, ',', '.') }} punti</span>
                    </x-ui.panel>
                @endif
            </section>
        @endif
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('leaderboardPlanSelector', ({ defaultUrl, initialUrl }) => ({
        selectedUrl: initialUrl || '',
        navigate() {
            const target = this.selectedUrl || defaultUrl;
            window.location.assign(target);
        },
    }));
});
@endscript
