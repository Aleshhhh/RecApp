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
            <div class="inline-flex rounded-xl border border-line bg-white p-1">
                <a
                    href="{{ route('gamification.leaderboard') }}"
                    @if ($activeTab === 'general') aria-current="page" @endif
                    class="rounded-lg px-4 py-2 text-sm font-bold {{ $activeTab === 'general' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                >
                    Classifica generale
                </a>
                @if ($selectedPlan !== null)
                    <a
                        href="{{ route('gamification.leaderboard.study-plan', $selectedPlan) }}"
                        @if ($activeTab === 'plan') aria-current="page" @endif
                        class="rounded-lg px-4 py-2 text-sm font-bold {{ $activeTab === 'plan' ? 'bg-brand text-white' : 'text-muted hover:text-ink' }}"
                    >
                        Piano: {{ \Illuminate\Support\Str::limit($selectedPlan->title, 28) }}
                    </a>
                @endif
            </div>

            @if ($accessiblePlans->isNotEmpty())
                <form
                    method="GET"
                    action="{{ route('gamification.leaderboard') }}"
                    class="flex items-center gap-2"
                    x-data="leaderboardPlanSelector({ defaultUrl: @js(route('gamification.leaderboard')) })"
                >
                    <x-ui.select name="plan" aria-label="Seleziona piano di studio" x-on:change="navigate($event)">
                        <option value="">Classifica per piano di studio...</option>
                        @foreach ($accessiblePlans as $plan)
                            <option value="{{ route('gamification.leaderboard.study-plan', $plan) }}" @selected($selectedPlan?->id === $plan->id)>
                                {{ $plan->title }} ({{ $plan->course->name ?? 'Corso' }})
                            </option>
                        @endforeach
                    </x-ui.select>
                </form>
            @endif
        </div>

        @if ($activeTab === 'plan' && $selectedPlanLeaderboard !== null)
            <section aria-label="Classifica del piano di studio" class="space-y-3">
                <x-ui.panel class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <p class="text-xs font-bold text-brand">{{ $selectedPlanLeaderboard['course_name'] }}</p>
                        <h2 class="font-display text-xl font-extrabold text-ink">{{ $selectedPlanLeaderboard['plan_title'] }}</h2>
                        <p class="text-xs text-muted">
                            Include sia gli studenti iscritti al piano originale sia chi lo ha importato/clonato.
                        </p>
                    </div>
                    <x-ui.pill>{{ $selectedPlanLeaderboard['participants_count'] }} partecipanti</x-ui.pill>
                </x-ui.panel>

                <x-ui.panel class="overflow-x-auto" tabindex="0">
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
                                <tr class="border-t border-line {{ $row['user_id'] === $currentUser->id ? 'bg-[#f1efff]' : '' }}">
                                    <td class="px-4 py-3 font-bold text-brand">#{{ $row['rank'] }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-ink">
                                            {{ $row['name'] }}
                                            @if ($row['user_id'] === $currentUser->id)
                                                <x-ui.pill class="ml-1">Tu</x-ui.pill>
                                            @endif
                                        </p>
                                        <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex max-w-[180px] items-center gap-2">
                                            <div class="flex-1">
                                                <x-ui.progress-bar :value="(int) round($row['completion_percentage'])" />
                                            </div>
                                            <span class="min-w-10 text-right text-xs font-bold text-brand">{{ number_format($row['completion_percentage'], 0) }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-bold">
                                        {{ $row['average_quiz_score'] !== null ? number_format($row['average_quiz_score'], 0).'%' : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $row['is_cloned_copy'] ? 'bg-[#fff0db] text-[#8e4c13]' : 'bg-[#dff6ef] text-[#146b56]' }}">
                                            {{ $row['is_cloned_copy'] ? 'Copia clonata' : 'Originale' }}
                                        </span>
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
                <x-ui.panel class="overflow-x-auto" tabindex="0">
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
                                <tr class="border-t border-line {{ $row['user_id'] === $currentUser->id ? 'bg-[#f1efff]' : '' }}">
                                    <td class="px-4 py-3 font-bold text-brand">#{{ $row['rank'] }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <x-ui.avatar :name="$row['name']" size="size-9 text-xs" />
                                            <div>
                                                <p class="font-bold text-ink">
                                                    {{ $row['name'] }}
                                                    @if ($row['user_id'] === $currentUser->id)
                                                        <x-ui.pill class="ml-1">Tu</x-ui.pill>
                                                    @endif
                                                </p>
                                                <p class="text-xs text-muted">{{ '@' . $row['username'] }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-extrabold text-ink">
                                        {{ number_format($row['total_points'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="mr-1 font-bold text-ink">{{ $row['badges_count'] }}</span>
                                            @foreach (array_slice($row['badges'], 0, 4) as $badge)
                                                <span title="{{ $badge['name'] }}" class="inline-grid size-7 place-items-center rounded-lg bg-[#eeecff] text-brand">
                                                    <x-ui.icon :name="$badge['icon_key']" :size="14" />
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold text-muted">
                                        {{ $row['current_streak'] }}g
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.pill tone="orange">Liv. {{ $row['level'] }}</x-ui.pill>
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
    window.Alpine.data('leaderboardPlanSelector', ({ defaultUrl }) => ({
        navigate(event) {
            const target = event.target?.value || defaultUrl;
            window.location.assign(target);
        },
    }));
});
@endscript
