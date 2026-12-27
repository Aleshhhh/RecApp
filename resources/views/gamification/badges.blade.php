@extends('layouts.app')

@section('title', 'I miei badge')

@section('content')
    @php
        // What the 3D viewer needs, for the badges that have a drawing.
        $board = [];
        foreach ($showcase['badges'] as $badge) {
            if (! is_file(public_path("images/badges/{$badge['slug']}.webp"))) {
                continue;
            }
            $date = $badge['awarded_at']?->timezone(config('app.timezone'))->format('d/m/Y');
            $board[$badge['slug']] = [
                'slug' => $badge['slug'],
                'name' => $badge['name'],
                'description' => $badge['description'],
                'date' => $date,
                'status' => $badge['earned']
                    ? "Sbloccato il {$date} · +{$badge['points_awarded']} pt"
                    : "Da sbloccare: {$badge['progress_current']} di {$badge['progress_target']} · +{$badge['points']} pt",
                'photo' => asset('images/badges/'.$badge['slug'].($badge['earned'] ? '' : '-raw').'.webp'),
            ];
        }
    @endphp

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
            <x-recapp.badge-unlocked :badges="$showcase['unnotified_badges']" />
        @endif

        {{-- Riepilogo punti, streak e badge --}}
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <x-ui.panel class="p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Punti totali</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-brand tabular-nums">{{ number_format($user->total_points, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted tabular-nums">Livello {{ intdiv($user->total_points, 250) + 1 }}</p>
            </x-ui.panel>

            <x-ui.panel class="p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Streak accessi</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-ink tabular-nums">{{ $user->activeStreak() }} {{ $user->activeStreak() === 1 ? 'giorno' : 'giorni' }}</p>
                <p class="mt-1 text-xs text-muted tabular-nums">Record personale: {{ $user->longest_streak }} {{ $user->longest_streak === 1 ? 'giorno' : 'giorni' }}</p>
            </x-ui.panel>

            <x-ui.panel class="col-span-2 p-4 sm:col-span-1">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Badge sbloccati</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-success tabular-nums">{{ $showcase['earned_count'] }} / {{ $showcase['total_count'] }}</p>
                <div class="mt-2">
                    <x-ui.progress-bar
                        :value="$showcase['total_count'] > 0 ? (int) round(($showcase['earned_count'] / $showcase['total_count']) * 100) : 0"
                        label="Progresso badge sbloccati"
                    />
                </div>
            </x-ui.panel>
        </section>

        {{-- Bacheca: le foto dei badge, ognuna apre il suo modello 3D --}}
        <section
            aria-label="Catalogo badge"
            x-data="badgeBoard(@js($board))"
            x-on:hashchange.window="follow()"
        >
            <x-ui.section-title title="Catalogo badge" />

            @if ($showcase['badges'] === [])
                <x-ui.empty title="Nessun badge disponibile" description="Il catalogo badge non è ancora stato configurato." />
            @else
                <ul class="grid grid-cols-2 gap-x-4 gap-y-8 rounded-2xl border border-line bg-panel px-4 py-6 sm:grid-cols-3 sm:px-6 lg:grid-cols-4 xl:grid-cols-5 min-[87.5rem]:grid-cols-7">
                    @foreach ($showcase['badges'] as $badge)
                        <li class="group relative flex flex-col items-center rounded-2xl text-center" x-on:pointerenter.once="preload()">
                            <x-recapp.badge-pin :badge="$badge" :size="124" :raw="! $badge['earned']" />
                            <h3 class="mt-3 font-display text-base leading-tight font-extrabold text-ink">
                                @isset($board[$badge['slug']])
                                    <a href="#{{ $badge['slug'] }}" class="after:absolute after:-inset-2 after:rounded-2xl focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-brand">{{ $badge['name'] }}</a>
                                @else
                                    {{ $badge['name'] }}
                                @endisset
                            </h3>
                            <p class="mt-1 mb-3 text-xs text-pretty text-muted">{{ $badge['description'] }}</p>

                            @if ($badge['earned'])
                                <p class="mt-auto text-xs font-bold text-success tabular-nums">
                                    Sbloccato · +{{ $badge['points_awarded'] }} pt
                                </p>
                            @else
                                <div class="mt-auto w-full max-w-36">
                                    <p class="mb-1.5 text-xs font-bold text-muted tabular-nums">
                                        <span class="sr-only">Da sbloccare:</span>
                                        {{ $badge['progress_current'] }} di {{ $badge['progress_target'] }} · +{{ $badge['points'] }} pt
                                    </p>
                                    <x-ui.progress-bar :value="$badge['progress_percent']" :label="'Avanzamento badge '.$badge['name']" />
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-ui.modal title="Badge" data-title-expr="badge.name" open-expr="opened" close-expr="close()">
                <div class="grid items-center gap-6 sm:grid-cols-2">
                    <div class="recapp-pin-stage relative mx-auto aspect-square w-full max-w-80">
                        <img x-bind:src="badge.photo" x-show="! live" alt="" class="absolute inset-0 size-full">
                        <div data-pin-stage x-bind:class="live ? '' : 'invisible'" class="absolute inset-0"></div>
                    </div>
                    <div class="grid gap-3">
                        <p class="text-base text-pretty text-ink" x-text="badge.description"></p>
                        <p class="font-bold tabular-nums" x-bind:class="badge.date ? 'text-success' : 'text-muted'" x-text="badge.status"></p>
                        <div x-show="live" class="mt-2 grid justify-items-start gap-2">
                            <x-ui.button type="button" variant="secondary" x-on:click="turn()">
                                <x-ui.icon name="rotate-cw" :size="16" />
                                <span x-text="turned ? 'Guarda il fronte' : 'Guarda il retro'"></span>
                            </x-ui.button>
                            <p class="text-xs text-muted">Trascina il badge per girarlo come vuoi.</p>
                        </div>
                        <p x-show="flat" x-cloak class="text-xs text-muted">Questo browser non riesce a mostrare il 3D: quella che vedi è una foto del badge.</p>
                    </div>
                </div>
            </x-ui.modal>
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
                        <article class="flex flex-col justify-between rounded-2xl border p-5 {{ $mission['completed'] ? 'border-success/40 bg-panel' : 'border-line bg-surface/60' }}">
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $mission['completed'] ? 'bg-success-soft text-success' : 'border border-line bg-panel text-brand' }}">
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
                                    <span class="{{ $mission['completed'] ? 'text-success' : 'text-muted' }}">{{ $mission['progress_count'] }} / {{ $mission['target_count'] }}</span>
                                    <span class="{{ $mission['completed'] ? 'text-success' : 'text-brand' }}">{{ $mission['progress_percent'] }}%</span>
                                </div>
                                <x-ui.progress-bar :value="$mission['progress_percent']" :label="'Progresso missione '.$mission['title']" />
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
