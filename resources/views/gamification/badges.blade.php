@extends('layouts.app')

@section('title', 'I miei badge')

@section('content')
    <div class="space-y-6">
        <x-ui.title title="I miei badge" description="Sblocca badge studiando con costanza, aiutando la community e condividendo materiali di qualità.">
            <x-slot:action>
                <x-ui.button variant="secondary" :href="route('gamification.leaderboard')">
                    <x-ui.icon name="trophy" :size="16" />
                    Classifiche
                </x-ui.button>
            </x-slot:action>
        </x-ui.title>

        @if (! empty($showcase['unnotified_badges']))
            <div role="status" class="rounded-2xl border border-indigo-200 bg-indigo-50 px-5 py-4 text-sm text-indigo-900">
                <p class="font-extrabold">Nuovi badge sbloccati!</p>
                <p class="mt-1">
                    {{ implode(', ', array_map(static fn (array $b): string => sprintf('%s (+%d pt)', $b['name'], $b['points']), $showcase['unnotified_badges'])) }}
                </p>
            </div>
        @endif

        {{-- Riepilogo punti, streak e badge --}}
        <section class="grid gap-3 sm:grid-cols-3">
            <x-ui.panel class="p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Punti totali</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-brand tabular-nums">{{ number_format($user->total_points, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted tabular-nums">Livello {{ intdiv($user->total_points, 250) + 1 }}</p>
            </x-ui.panel>

            <x-ui.panel class="p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Streak accessi</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-ink tabular-nums">{{ $user->activeStreak() }}g</p>
                <p class="mt-1 text-xs text-muted tabular-nums">Record personale: {{ $user->longest_streak }} {{ $user->longest_streak === 1 ? 'giorno' : 'giorni' }}</p>
            </x-ui.panel>

            <x-ui.panel class="p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Badge sbloccati</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-[#146b56] tabular-nums">{{ $showcase['earned_count'] }} / {{ $showcase['total_count'] }}</p>
                <div class="mt-2">
                    <x-ui.progress-bar
                        :value="$showcase['total_count'] > 0 ? (int) round(($showcase['earned_count'] / $showcase['total_count']) * 100) : 0"
                        label="Progresso badge sbloccati"
                    />
                </div>
            </x-ui.panel>
        </section>

        {{-- Missioni giornaliere automatiche (RF-6.6) --}}
        @if (! empty($dailyMissions['missions']))
            <section aria-label="Missioni giornaliere di oggi" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-xl font-extrabold text-ink">Missioni giornaliere di oggi</h2>
                        <p class="text-xs text-muted tabular-nums">
                            {{ $dailyMissions['total_count'] === 1 ? 'Completa la missione' : 'Completa tutte e '.$dailyMissions['total_count'].' le missioni' }} per ricevere un bonus extra di +{{ $dailyMissions['all_completed_bonus'] }} pt.
                        </p>
                    </div>
                    @if ($dailyMissions['all_completed'])
                        <x-ui.pill tone="teal" class="tabular-nums">
                            Tutte completate · +{{ $dailyMissions['all_completed_bonus'] }} pt bonus
                        </x-ui.pill>
                    @else
                        <x-ui.pill tone="neutral" class="tabular-nums">
                            {{ $dailyMissions['completed_count'] }} / {{ $dailyMissions['total_count'] }} completate
                        </x-ui.pill>
                    @endif
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    @foreach ($dailyMissions['missions'] as $mission)
                        <article class="flex flex-col justify-between rounded-2xl border p-5 {{ $mission['completed'] ? 'border-[#9ad8c6] bg-white' : 'border-line bg-surface/60' }}">
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $mission['completed'] ? 'bg-[#dff6ef] text-[#146b56]' : 'border border-line bg-white text-brand' }}">
                                        <x-ui.icon :name="$mission['icon_key']" :size="18" />
                                    </span>

                                    @if ($mission['completed'])
                                        <x-ui.pill tone="teal" class="tabular-nums">Completata · +{{ $mission['points_awarded'] }} pt</x-ui.pill>
                                    @else
                                        <x-ui.pill tone="neutral" class="tabular-nums">+{{ $mission['reward_points'] }} pt</x-ui.pill>
                                    @endif
                                </div>

                                <h3 class="mt-3 font-display text-base font-extrabold text-ink">{{ $mission['title'] }}</h3>
                                <p class="mt-1 text-xs leading-relaxed text-muted">{{ $mission['description'] }}</p>
                            </div>

                            <div class="mt-4 space-y-1.5">
                                <div class="flex items-center justify-between text-xs font-bold tabular-nums">
                                    <span class="{{ $mission['completed'] ? 'text-[#146b56]' : 'text-muted' }}">{{ $mission['progress_count'] }} / {{ $mission['target_count'] }}</span>
                                    <span class="{{ $mission['completed'] ? 'text-[#146b56]' : 'text-brand' }}">{{ $mission['progress_percent'] }}%</span>
                                </div>
                                <x-ui.progress-bar :value="$mission['progress_percent']" :label="'Progresso missione '.$mission['title']" />
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Griglia catalogo badge --}}
        <section aria-label="Catalogo badge">
            <x-ui.section-title title="Catalogo badge" />
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($showcase['badges'] as $badge)
                    <article class="flex flex-col justify-between rounded-2xl border p-5 {{ $badge['earned'] ? 'border-[#9ad8c6] bg-white' : 'border-line bg-surface/60' }}">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $badge['earned'] ? 'bg-[#dff6ef] text-[#146b56]' : 'border border-line bg-white text-muted' }}">
                                    <x-ui.icon :name="$badge['icon_key']" :size="20" />
                                </span>

                                @if ($badge['earned'])
                                    <span class="inline-flex items-center rounded-full bg-[#dff6ef] px-2.5 py-0.5 text-xs font-extrabold text-[#146b56] tabular-nums">
                                        Sbloccato · +{{ $badge['points_awarded'] }} pt
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full border border-line bg-white px-2.5 py-0.5 text-xs font-bold text-muted tabular-nums">
                                        Da sbloccare · +{{ $badge['points'] }} pt
                                    </span>
                                @endif
                            </div>

                            <h3 class="mt-3 font-display text-lg leading-snug font-extrabold text-ink">{{ $badge['name'] }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-muted text-pretty">{{ $badge['description'] }}</p>
                        </div>

                        <div class="mt-4 space-y-1.5">
                            <div class="flex items-center justify-between text-xs font-bold tabular-nums">
                                <span class="{{ $badge['earned'] ? 'text-[#146b56]' : 'text-muted' }}">
                                    {{ $badge['progress_current'] }} / {{ $badge['progress_target'] }}
                                </span>
                                <span class="{{ $badge['earned'] ? 'text-[#146b56]' : 'text-brand' }}">
                                    {{ $badge['progress_percent'] }}%
                                </span>
                            </div>
                            <x-ui.progress-bar :value="$badge['progress_percent']" :label="'Avanzamento badge ' . $badge['name']" />
                            @if ($badge['earned'] && $badge['awarded_at'] !== null)
                                <p class="pt-1 text-xs text-muted tabular-nums">
                                    Ottenuto il {{ $badge['awarded_at']->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                </p>
                            @endif
                        </div>
                    </article>
                @empty
                    <x-ui.empty title="Nessun badge disponibile" description="Il catalogo badge non è ancora stato configurato." />
                @endforelse
            </div>
        </section>
    </div>
@endsection
