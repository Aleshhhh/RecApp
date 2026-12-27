@extends('layouts.guest')

@section('title', 'Benvenuto su RecApp')

@section('content')
    <div class="grid gap-8">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center" aria-label="RecApp Home">
                <x-ui.brand />
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-brand-soft hover:text-brand"
                    :aria-label="$store.recapp.darkMode ? 'Attiva tema chiaro' : 'Attiva tema scuro di studio'"
                    :aria-pressed="$store.recapp.darkMode.toString()"
                    x-on:click="$store.recapp.toggleDarkMode()"
                >
                    <span x-show="$store.recapp.darkMode" x-cloak><x-ui.icon name="sun" :size="19" /></span>
                    <span x-show="!$store.recapp.darkMode"><x-ui.icon name="moon" :size="19" /></span>
                </button>

                @auth
                    <x-ui.button variant="primary" :href="route('dashboard')">
                        Apri la dashboard
                        <x-ui.icon name="arrow-right" :size="16" />
                    </x-ui.button>
                @else
                    <x-ui.button variant="subtle" :href="route('identity.login')">
                        Accedi
                    </x-ui.button>
                    <x-ui.button variant="primary" :href="route('identity.register')" class="max-sm:hidden">
                        Registrati
                    </x-ui.button>
                @endauth
            </div>
        </header>

        <section class="relative overflow-hidden rounded-3xl border border-line bg-panel p-7 shadow-sm sm:p-10 lg:p-12">
            <div class="grid items-center gap-10 lg:grid-cols-[1.25fr_0.95fr]">
                <div>
                    <h1 class="font-display text-4xl leading-[1.08] font-extrabold tracking-[-0.03em] text-balance text-ink sm:text-5xl">
                        Trasforma gli appunti del Politecnico in studio attivo.
                    </h1>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-pretty text-muted">
                        I materiali dei tuoi insegnamenti diventano piani di studio a tappe: leggi i PDF, ti metti alla prova con i quiz e ripassi al momento giusto.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        @auth
                            <x-ui.button variant="primary" :href="route('dashboard')">
                                Vai alla tua dashboard
                                <x-ui.icon name="arrow-right" :size="16" />
                            </x-ui.button>
                            <x-ui.button variant="secondary" :href="route('materials.subjects')">
                                Esplora le materie
                            </x-ui.button>
                        @else
                            <x-ui.button variant="primary" :href="route('identity.register')">
                                Registrati con @studenti.poliba.it
                                <x-ui.icon name="arrow-right" :size="16" />
                            </x-ui.button>
                            <x-ui.button variant="secondary" :href="route('identity.login')">
                                Hai già un account? Accedi
                            </x-ui.button>
                        @endauth
                    </div>

                    <p class="mt-4 text-xs font-medium text-muted">
                        Accesso riservato agli studenti del Politecnico di Bari con iscrizione automatica agli insegnamenti del proprio Corso di Laurea.
                    </p>
                </div>

                <div class="rounded-2xl bg-brand-soft p-6">
                    <h2 class="font-display text-base font-extrabold text-ink">Come funziona il ciclo di studio</h2>
                    <ol class="mt-4 grid gap-3.5 text-sm">
                        <li class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-panel font-display text-xs font-extrabold text-brand tabular-nums">1</span>
                            <div>
                                <p class="font-bold text-ink text-pretty">Materiali ordinati per insegnamento</p>
                                <p class="mt-0.5 text-xs text-muted text-pretty">Dispense, appunti, slide ed esercizi svolti, divisi per corso e anno accademico.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-panel font-display text-xs font-extrabold text-brand tabular-nums">2</span>
                            <div>
                                <p class="font-bold text-ink text-pretty">Piani a tappe, quiz e ripassi</p>
                                <p class="mt-0.5 text-xs text-muted text-pretty">Finisci un passaggio per sbloccare il prossimo. RecApp ti dice quando ripassare.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-panel font-display text-xs font-extrabold text-brand tabular-nums">3</span>
                            <div>
                                <p class="font-bold text-ink text-pretty">Domande e risposte tra colleghi</p>
                                <p class="mt-0.5 text-xs text-muted text-pretty">Chiedi un dubbio d'esame, scegli la risposta giusta, accumula punti e badge.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>

            <div class="mt-10 flex flex-wrap items-center gap-x-10 gap-y-6 border-t border-line pt-8">
                <div class="min-w-60 flex-1">
                    <h2 class="font-display text-xl font-extrabold tracking-[-0.02em] text-ink">Lo studio lascia il segno</h2>
                    <p class="mt-1 max-w-[42ch] text-sm leading-relaxed text-pretty text-muted">
                        Costanza, quiz superati, risposte utili ai colleghi: ogni traguardo diventa un badge da tenere.
                    </p>
                </div>
                <ul class="flex gap-1 sm:gap-3" aria-hidden="true">
                    @foreach (['costanza-5', 'lettore-attivo', 'tutor', 'maestro-del-ripasso', 'costanza-100'] as $slug)
                        <li class="group">
                            <x-recapp.badge-pin :badge="['slug' => $slug, 'icon_key' => 'star']" :size="92" class="max-sm:size-14" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </div>
@endsection
