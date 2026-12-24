@extends('layouts.app')

@section('title', 'Classifiche')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="Classifiche" description="Confronta i tuoi punti, i badge ottenuti e l'avanzamento nei piani di studio con gli altri studenti.">
            <x-slot:action>
                <x-ui.button variant="secondary" :href="route('gamification.badges')">
                    I miei badge
                </x-ui.button>
            </x-slot:action>
        </x-ui.title>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap rounded-md border border-line bg-surface p-0.5">
                <a
                    href="{{ route('gamification.leaderboard') }}"
                    @if ($activeTab === 'general') aria-current="page" @endif
                    class="inline-flex min-h-8 items-center rounded px-3 text-xs font-medium transition-colors duration-120 {{ $activeTab === 'general' ? 'bg-panel text-ink shadow-2xs ring-1 ring-line' : 'text-muted hover:text-ink' }}"
                >
                    Classifica generale
                </a>
                @if ($selectedPlan !== null)
                    <a
                        href="{{ route('gamification.leaderboard.study-plan', $selectedPlan) }}"
                        @if ($activeTab === 'plan') aria-current="page" @endif
                        class="inline-flex min-h-8 items-center rounded px-3 text-xs font-medium transition-colors duration-120 {{ $activeTab === 'plan' ? 'bg-panel text-ink shadow-2xs ring-1 ring-line' : 'text-muted hover:text-ink' }}"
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
                    <div class="min-w-[240px] flex-1 sm:flex-initial">
                        <x-ui.select name="plan" aria-label="Seleziona piano di studio" x-model="selectedUrl">
                            <option value="">Classifica per piano di studio...</option>
                            @foreach ($accessiblePlans as $plan)
                                <option value="{{ route('gamification.leaderboard.study-plan', $plan) }}">
                                    {{ $plan->title }} ({{ $plan->course->name ?? 'Corso' }})
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <x-ui.button type="submit" variant="secondary">Apri</x-ui.button>
                </form>
            @endif
        </div>

        @if ($activeTab === 'plan' && $selectedPlanLeaderboard !== null)
            <section aria-label="Classifica del piano di studio" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-3.5 sm:px-5">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-ink text-balance">{{ $selectedPlanLeaderboard['plan_title'] }}</h2>
                        <p class="mt-0.5 text-xs text-muted text-pretty">
                            <span class="font-medium text-ink">{{ $selectedPlanLeaderboard['course_name'] }}</span>
                            — include gli studenti iscritti al piano originale e chi lo ha importato.
                        </p>
                    </div>
                    <x-ui.pill tone="neutral" class="tabular-nums">{{ $selectedPlanLeaderboard['participants_count'] }} partecipanti</x-ui.pill>
                </div>

                <div class="grid gap-3 md:hidden">
                    @forelse ($selectedPlanLeaderboard['rows'] as $row)
                        @php
                            $rowCompletion = (int) round($row['completion_percentage']);
                        @endphp
                        <article class="rounded-lg border p-4 {{ $row['user_id'] === $currentUser->id ? 'border-line-strong bg-surface' : 'border-line bg-panel' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink">
                                        <span class="mr-1.5 font-mono text-muted tabular-nums">#{{ str_pad((string) $row['rank'], 2, '0', STR_PAD_LEFT) }}</span>
                                        {{ $row['name'] }}
                                        @if ($row['user_id'] === $currentUser->id)
                                            <x-ui.pill tone="brand" class="ml-1">Tu</x-ui.pill>
                                        @endif
                                    </p>
                                    <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                </div>
                                <x-ui.pill :tone="$row['is_cloned_copy'] ? 'neutral' : 'success'" class="shrink-0">
                                    {{ $row['is_cloned_copy'] ? 'Copia clonata' : 'Originale' }}
                                </x-ui.pill>
                            </div>
                            <div class="mt-3 space-y-1.5">
                                <div class="flex items-center justify-between text-xs tabular-nums">
                                    <span class="text-muted">Completamento</span>
                                    <span class="font-mono font-medium text-ink">{{ $rowCompletion }}%</span>
                                </div>
                                <x-ui.progress-bar :value="$rowCompletion" :tone="$rowCompletion >= 100 ? 'success' : 'brand'" :label="'Avanzamento ' . $row['name']" />
                                <p class="pt-1 text-xs text-muted tabular-nums">
                                    Media quiz: <strong class="font-mono text-ink">{{ $row['average_quiz_score'] !== null ? number_format($row['average_quiz_score'], 0).'%' : '—' }}</strong>
                                </p>
                            </div>
                        </article>
                    @empty
                        <x-ui.panel class="p-6 text-center text-sm text-muted">
                            Nessuno studente ha ancora avviato questo piano di studio.
                        </x-ui.panel>
                    @endforelse
                </div>

                <x-ui.panel class="hidden overflow-x-auto md:block" tabindex="0">
                    <table class="recapp-table w-full min-w-[620px] text-left">
                        <thead class="bg-surface">
                            <tr>
                                <th scope="col" class="px-4 py-3">Posizione</th>
                                <th scope="col" class="px-4 py-3">Studente</th>
                                <th scope="col" class="px-4 py-3">Completamento</th>
                                <th scope="col" class="px-4 py-3">Media quiz</th>
                                <th scope="col" class="px-4 py-3">Percorso</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($selectedPlanLeaderboard['rows'] as $row)
                                @php
                                    $rowCompletion = (int) round($row['completion_percentage']);
                                @endphp
                                <tr class="{{ $row['user_id'] === $currentUser->id ? 'bg-surface' : '' }}">
                                    <td class="px-4 py-3 font-mono text-xs font-medium text-muted tabular-nums">#{{ str_pad((string) $row['rank'], 2, '0', STR_PAD_LEFT) }}</td>
                                    <td class="px-4 py-3">
                                        <p class="text-[13px] font-medium text-ink">
                                            {{ $row['name'] }}
                                            @if ($row['user_id'] === $currentUser->id)
                                                <x-ui.pill tone="brand" class="ml-1">Tu</x-ui.pill>
                                            @endif
                                        </p>
                                        <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex max-w-[180px] items-center gap-2.5">
                                            <div class="flex-1">
                                                <x-ui.progress-bar :value="$rowCompletion" :tone="$rowCompletion >= 100 ? 'success' : 'brand'" :label="'Avanzamento ' . $row['name']" />
                                            </div>
                                            <span class="min-w-9 text-right font-mono text-xs font-medium text-ink tabular-nums">{{ $rowCompletion }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs font-medium text-ink tabular-nums">
                                        {{ $row['average_quiz_score'] !== null ? number_format($row['average_quiz_score'], 0).'%' : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.pill :tone="$row['is_cloned_copy'] ? 'neutral' : 'success'">
                                            {{ $row['is_cloned_copy'] ? 'Copia clonata' : 'Originale' }}
                                        </x-ui.pill>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-muted">
                                        Nessuno studente ha ancora avviato questo piano di studio.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.panel>
            </section>
        @else
            <section aria-label="Classifica generale">
                <div class="grid gap-3 md:hidden">
                    @forelse ($generalLeaderboard as $row)
                        <article class="rounded-lg border p-4 {{ $row['user_id'] === $currentUser->id ? 'border-line-strong bg-surface' : 'border-line bg-panel' }}">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="font-mono text-xs font-medium text-muted tabular-nums">#{{ str_pad((string) $row['rank'], 2, '0', STR_PAD_LEFT) }}</span>
                                    <x-ui.avatar :name="$row['name']" size="size-8" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">
                                            {{ $row['name'] }}
                                            @if ($row['user_id'] === $currentUser->id)
                                                <x-ui.pill tone="brand" class="ml-1">Tu</x-ui.pill>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                    </div>
                                </div>
                                <x-ui.pill tone="neutral" class="shrink-0 font-mono tabular-nums">Liv. {{ $row['level'] }}</x-ui.pill>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5 text-xs tabular-nums">
                                <span class="font-mono font-medium text-ink">{{ number_format($row['total_points'], 0, ',', '.') }} pt</span>
                                <span class="text-muted">Streak {{ $row['current_streak'] }}g</span>
                                <span class="text-muted">{{ $row['badges_count'] }} badge</span>
                            </div>
                        </article>
                    @empty
                        <x-ui.panel class="p-6 text-center text-sm text-muted">
                            Nessuno studente attivo presente in classifica.
                        </x-ui.panel>
                    @endforelse
                </div>

                <x-ui.panel class="hidden overflow-x-auto md:block" tabindex="0">
                    <table class="recapp-table w-full min-w-[680px] text-left">
                        <thead class="bg-surface">
                            <tr>
                                <th scope="col" class="px-4 py-3">Posizione</th>
                                <th scope="col" class="px-4 py-3">Studente</th>
                                <th scope="col" class="px-4 py-3">Punti</th>
                                <th scope="col" class="px-4 py-3">Badge</th>
                                <th scope="col" class="px-4 py-3">Streak</th>
                                <th scope="col" class="px-4 py-3">Livello</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($generalLeaderboard as $row)
                                <tr class="{{ $row['user_id'] === $currentUser->id ? 'bg-surface' : '' }}">
                                    <td class="px-4 py-3 font-mono text-xs font-medium text-muted tabular-nums">#{{ str_pad((string) $row['rank'], 2, '0', STR_PAD_LEFT) }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <x-ui.avatar :name="$row['name']" size="size-8" />
                                            <div>
                                                <p class="text-[13px] font-medium text-ink">
                                                    {{ $row['name'] }}
                                                    @if ($row['user_id'] === $currentUser->id)
                                                        <x-ui.pill tone="brand" class="ml-1">Tu</x-ui.pill>
                                                    @endif
                                                </p>
                                                <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[13px] font-medium text-ink tabular-nums">
                                        {{ number_format($row['total_points'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                                            <span class="mr-1 font-mono text-xs font-medium text-ink">{{ $row['badges_count'] }}</span>
                                            @foreach (array_slice($row['badges'], 0, 4) as $badge)
                                                <span title="{{ $badge['name'] }}" class="inline-grid size-6 place-items-center rounded border border-line bg-surface text-muted">
                                                    <x-ui.icon :name="$badge['icon_key']" :size="12" />
                                                    <span class="sr-only">{{ $badge['name'] }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-muted tabular-nums">
                                        {{ $row['current_streak'] }}g
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.pill tone="neutral" class="font-mono tabular-nums">Liv. {{ $row['level'] }}</x-ui.pill>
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
