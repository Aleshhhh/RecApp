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
            <div role="status" class="rounded-md border border-brand-border bg-brand-soft px-5 py-4 text-sm text-ink">
                <p class="font-semibold text-brand">Nuovi badge sbloccati!</p>
                <p class="mt-1">
                    {{ implode(', ', array_map(static fn (array $b): string => sprintf('%s (+%d pt)', $b['name'], $b['points']), $showcase['unnotified_badges'])) }}
                </p>
            </div>
        @endif

        {{-- Riepilogo punti, streak e badge (fascia unificata) --}}
        <section
            aria-label="Riepilogo progressi"
            class="grid divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel sm:grid-cols-3 sm:divide-x sm:divide-y-0"
        >
            <div class="px-5 py-4">
                <p class="text-xs font-medium text-muted">Punti totali</p>
                <p class="mt-1 font-mono text-2xl font-semibold text-brand tabular-nums">{{ number_format($user->total_points, 0, ',', '.') }}</p>
                <p class="mt-1 font-mono text-xs text-muted tabular-nums">Livello {{ intdiv($user->total_points, 250) + 1 }}</p>
            </div>

            <div class="px-5 py-4">
                <p class="text-xs font-medium text-muted">Streak accessi</p>
                <p class="mt-1 font-mono text-2xl font-semibold text-ink tabular-nums">{{ $user->current_streak }}g</p>
                <p class="mt-1 text-xs text-muted tabular-nums">Record personale: <span class="font-mono">{{ $user->longest_streak }}</span> giorni</p>
            </div>

            <div class="px-5 py-4">
                <p class="text-xs font-medium text-muted">Badge sbloccati</p>
                <p class="mt-1 font-mono text-2xl font-semibold text-success tabular-nums">{{ $showcase['earned_count'] }} / {{ $showcase['total_count'] }}</p>
                <div class="mt-2.5">
                    <x-ui.progress-bar
                        :value="$showcase['total_count'] > 0 ? (int) round(($showcase['earned_count'] / $showcase['total_count']) * 100) : 0"
                        tone="success"
                        label="Progresso badge sbloccati"
                    />
                </div>
            </div>
        </section>

        {{-- Griglia catalogo badge --}}
        <section aria-label="Catalogo badge" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($showcase['badges'] as $badge)
                <article class="flex h-full flex-col rounded-lg border p-5 {{ $badge['earned'] ? 'border-success-border bg-panel' : 'border-line bg-surface-subtle/50' }}">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-md border {{ $badge['earned'] ? 'border-success-border bg-success-soft text-success' : 'border-line bg-panel text-muted' }}">
                                <x-ui.icon :name="$badge['icon_key']" :size="18" />
                            </span>

                            @if ($badge['earned'])
                                <x-ui.pill tone="success" class="font-mono tabular-nums">
                                    Sbloccato · +{{ $badge['points_awarded'] }} pt
                                </x-ui.pill>
                            @else
                                <x-ui.pill tone="neutral" class="font-mono tabular-nums">
                                    +{{ $badge['points'] }} pt
                                </x-ui.pill>
                            @endif
                        </div>

                        <h2 class="mt-3 font-display text-base font-bold text-ink">{{ $badge['name'] }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-muted text-pretty">{{ $badge['description'] }}</p>
                    </div>

                    <div class="mt-auto space-y-1.5 pt-4">
                        <div class="flex items-center justify-between font-mono text-xs font-medium tabular-nums">
                            <span class="{{ $badge['earned'] ? 'text-success' : 'text-muted' }}">
                                {{ $badge['progress_current'] }} / {{ $badge['progress_target'] }}
                            </span>
                            <span class="{{ $badge['earned'] ? 'text-success' : 'text-brand' }}">
                                {{ $badge['progress_percent'] }}%
                            </span>
                        </div>
                        <x-ui.progress-bar :value="$badge['progress_percent']" :tone="$badge['earned'] ? 'success' : 'brand'" :label="'Avanzamento badge ' . $badge['name']" />
                        <p class="min-h-4 pt-1 text-[11px] text-muted tabular-nums">
                            @if ($badge['earned'] && $badge['awarded_at'] !== null)
                                Ottenuto il <span class="font-mono">{{ $badge['awarded_at']->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                            @endif
                        </p>
                    </div>
                </article>
            @empty
                <x-ui.empty title="Nessun badge disponibile" description="Il catalogo badge non è ancora stato configurato." />
            @endforelse
        </section>
    </div>
@endsection
