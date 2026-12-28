@extends('layouts.app')

@section('title', 'Classifiche')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="Classifiche" description="Confronta i tuoi punti, i badge ottenuti e l'avanzamento nei piani di studio con gli altri studenti.">
            <x-slot:action>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" :href="route('gamification.badges')">
                        <x-ui.icon name="sparkles" :size="16" />
                        I miei badge
                    </x-ui.button>
                </div>
            </x-slot:action>
        </x-ui.title>

        {{-- Navigazione schede --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap rounded-xl border border-line bg-panel p-1">
                <a
                    href="{{ route('gamification.leaderboard') }}"
                    @if ($activeTab === 'general') aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-bold transition-colors {{ $activeTab === 'general' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                >
                    Classifica generale
                </a>
                @if ($selectedPlan !== null)
                    <a
                        href="{{ route('gamification.leaderboard.study-plan', $selectedPlan) }}"
                        @if ($activeTab === 'plan') aria-current="page" @endif
                        class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-bold transition-colors {{ $activeTab === 'plan' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                    >
                        Piano: {{ \Illuminate\Support\Str::limit($selectedPlan->title, 28) }}
                    </a>
                @endif
            </div>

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
                <x-ui.panel class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-brand">{{ $selectedPlanLeaderboard['course_name'] }}</p>
                        <h2 class="font-display text-xl font-extrabold text-ink text-balance">{{ $selectedPlanLeaderboard['plan_title'] }}</h2>
                        <p class="text-xs text-muted text-pretty">
                            Include sia gli studenti iscritti al piano originale sia chi lo ha importato/clonato.
                        </p>
                    </div>
                    <x-ui.pill class="tabular-nums">{{ $selectedPlanLeaderboard['participants_count'] }} {{ $selectedPlanLeaderboard['participants_count'] === 1 ? 'partecipante' : 'partecipanti' }}</x-ui.pill>
                </x-ui.panel>

                {{-- Vista mobile a schede --}}
                <div class="grid grid-cols-1 gap-3 md:hidden">
                    @forelse ($selectedPlanLeaderboard['rows'] as $row)
                        @php
                            $rowCompletion = (int) round($row['completion_percentage']);
                        @endphp
                        <article class="rounded-2xl border p-4 {{ $row['user_id'] === $currentUser->id ? 'border-brand/50 bg-brand-soft' : 'border-line bg-panel' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-display text-base font-extrabold text-ink">
                                        <span class="mr-1.5 text-brand tabular-nums">#{{ $row['rank'] }}</span>
                                        {{ $row['name'] }}
                                        @if ($row['user_id'] === $currentUser->id)
                                            <x-ui.pill tone="solid" class="ml-1">Tu</x-ui.pill>
                                        @endif
                                    </p>
                                    <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                </div>
                                <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['is_cloned_copy'] ? 'bg-warning-soft text-warning' : 'bg-success-soft text-success' }}">
                                    {{ $row['is_cloned_copy'] ? 'Copia clonata' : 'Originale' }}
                                </span>
                            </div>
                            <div class="mt-3 space-y-1.5">
                                <div class="flex items-center justify-between text-xs font-bold tabular-nums">
                                    <span class="text-muted">Completamento</span>
                                    <span class="text-brand">{{ $rowCompletion }}%</span>
                                </div>
                                <x-ui.progress-bar :value="$rowCompletion" :label="'Avanzamento ' . $row['name']" />
                                <p class="pt-1 text-xs text-muted tabular-nums">
                                    Media quiz: <strong class="text-ink">{{ $row['average_quiz_score'] !== null ? number_format($row['average_quiz_score'], 0).'%' : '—' }}</strong>
                                </p>
                            </div>
                        </article>
                    @empty
                        <x-ui.panel class="p-6 text-center text-sm text-muted">
                            Nessuno ha ancora completato un passo o tentato un quiz di questo piano.
                        </x-ui.panel>
                    @endforelse
                </div>

                {{-- Vista desktop tabellare --}}
                <x-ui.panel class="hidden overflow-x-auto md:block" tabindex="0">
                    <table class="w-full min-w-[620px] text-left">
                        <thead class="bg-surface">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-bold">Posizione</th>
                                <th scope="col" class="px-4 py-3 font-bold">Studente</th>
                                <th scope="col" class="px-4 py-3 font-bold">Completamento</th>
                                <th scope="col" class="px-4 py-3 font-bold">Media quiz</th>
                                <th scope="col" class="px-4 py-3 font-bold">Percorso</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($selectedPlanLeaderboard['rows'] as $row)
                                @php
                                    $rowCompletion = (int) round($row['completion_percentage']);
                                @endphp
                                <tr class="border-t border-line {{ $row['user_id'] === $currentUser->id ? 'bg-brand-soft' : '' }}">
                                    <td class="px-4 py-3 font-bold text-brand tabular-nums">#{{ $row['rank'] }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-ink">
                                            {{ $row['name'] }}
                                            @if ($row['user_id'] === $currentUser->id)
                                                <x-ui.pill tone="solid" class="ml-1">Tu</x-ui.pill>
                                            @endif
                                        </p>
                                        <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex max-w-[180px] items-center gap-2">
                                            <div class="flex-1">
                                                <x-ui.progress-bar :value="$rowCompletion" :label="'Avanzamento ' . $row['name']" />
                                            </div>
                                            <span class="min-w-10 text-right text-xs font-bold text-brand tabular-nums">{{ $rowCompletion }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-bold tabular-nums">
                                        {{ $row['average_quiz_score'] !== null ? number_format($row['average_quiz_score'], 0).'%' : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['is_cloned_copy'] ? 'bg-warning-soft text-warning' : 'bg-success-soft text-success' }}">
                                            {{ $row['is_cloned_copy'] ? 'Copia clonata' : 'Originale' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-muted">
                                        Nessuno ha ancora completato un passo o tentato un quiz di questo piano.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.panel>
            </section>
        @else
            <section aria-label="Classifica generale">
                {{-- Vista mobile a schede --}}
                <div class="grid grid-cols-1 gap-3 md:hidden">
                    @forelse ($generalLeaderboard as $row)
                        <article class="rounded-2xl border p-4 {{ $row['user_id'] === $currentUser->id ? 'border-brand/50 bg-brand-soft' : 'border-line bg-panel' }}">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="font-display text-base font-extrabold text-brand tabular-nums">#{{ $row['rank'] }}</span>
                                    <x-ui.avatar :name="$row['name']" size="size-9 text-xs" :class="$row['user_id'] === $currentUser->id ? 'ring-2 ring-brand/40' : ''" />
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-ink">
                                            {{ $row['name'] }}
                                            @if ($row['user_id'] === $currentUser->id)
                                                <x-ui.pill tone="solid" class="ml-1">Tu</x-ui.pill>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                    </div>
                                </div>
                                <x-ui.pill tone="orange" class="shrink-0 tabular-nums">Liv. {{ $row['level'] }}</x-ui.pill>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5 text-xs tabular-nums">
                                <span class="font-extrabold text-ink">{{ number_format($row['total_points'], 0, ',', '.') }} pt</span>
                                <span class="font-semibold text-muted">Streak {{ $row['current_streak'] }}g</span>
                                <span class="flex items-center gap-1 font-semibold text-muted">
                                    <span>{{ $row['badges_count'] }} badge</span>
                                    @foreach (array_slice($row['badges'], 0, 3) as $badge)
                                        <x-recapp.badge-pin :badge="$badge" :size="28" :alt="$badge['name']" :title="$badge['name']" />
                                    @endforeach
                                </span>
                            </div>
                        </article>
                    @empty
                        <x-ui.panel class="p-6 text-center text-sm text-muted">
                            Nessuno studente attivo presente in classifica.
                        </x-ui.panel>
                    @endforelse
                </div>

                {{-- Vista desktop tabellare --}}
                <x-ui.panel class="hidden overflow-x-auto md:block" tabindex="0">
                    <table class="w-full min-w-[680px] text-left">
                        <thead class="bg-surface">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-bold">Posizione</th>
                                <th scope="col" class="px-4 py-3 font-bold">Studente</th>
                                <th scope="col" class="px-4 py-3 font-bold">Punti</th>
                                <th scope="col" class="px-4 py-3 font-bold">Badge</th>
                                <th scope="col" class="px-4 py-3 font-bold">Streak</th>
                                <th scope="col" class="px-4 py-3 font-bold">Livello</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($generalLeaderboard as $row)
                                <tr class="border-t border-line {{ $row['user_id'] === $currentUser->id ? 'bg-brand-soft' : '' }}">
                                    <td class="px-4 py-3 font-bold text-brand tabular-nums">#{{ $row['rank'] }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <x-ui.avatar :name="$row['name']" size="size-9 text-xs" :class="$row['user_id'] === $currentUser->id ? 'ring-2 ring-brand/40' : ''" />
                                            <div>
                                                <p class="font-bold text-ink">
                                                    {{ $row['name'] }}
                                                    @if ($row['user_id'] === $currentUser->id)
                                                        <x-ui.pill tone="solid" class="ml-1">Tu</x-ui.pill>
                                                    @endif
                                                </p>
                                                <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-extrabold text-ink tabular-nums">
                                        {{ number_format($row['total_points'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-1 tabular-nums">
                                            <span class="mr-1 font-bold text-ink">{{ $row['badges_count'] }}</span>
                                            @foreach (array_slice($row['badges'], 0, 4) as $badge)
                                                <x-recapp.badge-pin :badge="$badge" :size="34" :alt="$badge['name']" :title="$badge['name']" />
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold text-muted tabular-nums">
                                        {{ $row['current_streak'] }}g
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.pill tone="orange" class="tabular-nums">Liv. {{ $row['level'] }}</x-ui.pill>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-muted">
                                        Nessuno studente attivo presente in classifica.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.panel>

                @if ($ownRank !== null)
                    <x-ui.panel class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 !border-brand/50 !bg-brand-soft p-4 tabular-nums">
                        <span class="font-bold text-ink">La tua posizione</span>
                        <span class="font-display text-lg font-extrabold text-brand">#{{ $ownRank }}</span>
                        <span class="min-w-0 flex-1 truncate font-bold text-ink">{{ $currentUser->name }}</span>
                        <span class="font-extrabold text-ink">{{ number_format($currentUser->total_points, 0, ',', '.') }} pt</span>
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
