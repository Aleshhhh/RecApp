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
        <x-ui.title icon="star" :tone="9" video="badges" title="I miei badge" description="Sblocca badge studiando con costanza, aiutando la community e condividendo materiali di qualità.">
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
        <x-ui.stat-strip role="group" aria-label="Riepilogo" class="grid-cols-2 sm:grid-cols-3" cell="last:max-sm:col-span-2" :items="[
            ['label' => 'Punti totali', 'value' => number_format($user->total_points, 0, ',', '.'), 'note' => 'Livello '.(intdiv($user->total_points, 250) + 1)],
            ['label' => 'Streak accessi', 'value' => trans_choice(':count giorno|:count giorni', $user->activeStreak()), 'note' => 'Record personale: '.trans_choice(':count giorno|:count giorni', $user->longest_streak)],
            ['label' => 'Badge sbloccati', 'value' => $showcase['earned_count'].' di '.$showcase['total_count'], 'note' => $showcase['earned_count'] === $showcase['total_count'] ? 'Li hai vinti tutti' : 'Quelli grigi sono ancora da vincere'],
        ]" />

        {{-- Bacheca: le foto dei badge, ognuna apre il suo modello 3D --}}
        <section
            aria-label="Catalogo badge"
            x-data="badgeBoard(@js($board))"
            x-on:hashchange.window="follow()"
        >
            <x-ui.section-title title="Catalogo badge" />
            <p class="-mt-2 mb-4 text-muted">Trascina un badge per farlo girare. Aprilo per vederlo grande e leggere cosa c’è inciso sul retro.</p>

            @if ($showcase['badges'] === [])
                <x-ui.empty icon="star" title="Nessun badge disponibile" description="Il catalogo badge non è ancora stato configurato." />
            @else
                <ul class="grid grid-cols-2 gap-x-4 gap-y-8 rounded-2xl border border-line bg-panel px-4 py-6 sm:grid-cols-3 sm:px-6 lg:grid-cols-4 xl:grid-cols-5 min-[87.5rem]:grid-cols-7">
                    @foreach ($showcase['badges'] as $badge)
                        <li id="pin-{{ $badge['slug'] }}" class="recapp-pin-card group relative flex flex-col items-center rounded-2xl text-center">
                            <x-recapp.badge-pin :badge="$badge" :size="132" :raw="! $badge['earned']" live :spins="$badge['earned'] ? 1 : 0" />
                            <h3 class="mt-3 font-display text-base leading-tight font-extrabold text-ink">
                                @isset($board[$badge['slug']])
                                    <a href="#{{ $badge['slug'] }}" class="after:absolute after:-inset-2 after:rounded-2xl focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-brand">{{ $badge['name'] }}</a>
                                @else
                                    {{ $badge['name'] }}
                                @endisset
                            </h3>
                            <p class="mt-1 mb-3 text-xs text-muted">{{ $badge['description'] }}</p>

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
                        <p class="text-base text-ink" x-text="badge.description"></p>
                        <p class="font-bold tabular-nums" x-bind:class="badge.date ? 'text-success' : 'text-muted'" x-text="badge.status"></p>
                        <div x-show="live" class="mt-2 grid justify-items-start gap-2">
                            <x-ui.button type="button" variant="secondary" x-on:click="turn()">
                                <x-ui.icon name="rotate-cw" :size="16" />
                                <span x-text="turned ? 'Guarda il fronte' : 'Guarda il retro'"></span>
                            </x-ui.button>
                            <p class="text-xs text-muted">Trascinalo per girarlo: con un colpo deciso gira da solo.</p>
                        </div>
                        <p x-show="flat" x-cloak class="text-xs text-muted">Questo browser non riesce a mostrare il 3D: quella che vedi è una foto del badge.</p>
                    </div>
                </div>
            </x-ui.modal>
        </section>

        {{-- Missioni giornaliere automatiche (RF-6.6) --}}
        @if (! empty($dailyMissions['missions']))
            <section aria-label="Missioni giornaliere di oggi" class="space-y-4">
                <div>
                    <h2 class="font-display text-xl font-extrabold tracking-[-.035em] text-ink">Missioni giornaliere di oggi</h2>
                    <p class="mt-0.5 text-muted tabular-nums">
                        @if ($dailyMissions['all_completed'])
                            Tutte completate: +{{ $dailyMissions['all_completed_bonus'] }} punti in più. Domani ne trovi di nuove.
                        @else
                            {{ $dailyMissions['completed_count'] }} di {{ $dailyMissions['total_count'] }} completate. Finiscile tutte per avere +{{ $dailyMissions['all_completed_bonus'] }} punti in più.
                        @endif
                    </p>
                </div>

                <ul class="grid gap-x-10 gap-y-6 rounded-2xl border border-line bg-panel p-5 md:grid-cols-3">
                    @foreach ($dailyMissions['missions'] as $mission)
                        <x-recapp.mission :$mission />
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
