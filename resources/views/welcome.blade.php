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
                    <x-ui.button variant="primary" :href="route('identity.register')">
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
                        RecApp riunisce i materiali dei tuoi insegnamenti in piani di studio sequenziali con verifica sui PDF, quiz di richiamo attivo, ripasso distribuito (Spaced Retrieval) e Q&amp;A di corso.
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
                                <p class="font-bold text-ink text-pretty">Archivio verificato per insegnamento</p>
                                <p class="mt-0.5 text-xs text-muted text-pretty">Dispense, appunti, slide ed esercizi svolti organizzati per corso e anno accademico.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-panel font-display text-xs font-extrabold text-brand tabular-nums">2</span>
                            <div>
                                <p class="font-bold text-ink text-pretty">Piani sequenziali, quiz e Spaced&nbsp;Retrieval</p>
                                <p class="mt-0.5 text-xs text-muted text-pretty">Sblocca il materiale successivo al completamento e ripassa alla scadenza calcolata dal server.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-panel font-display text-xs font-extrabold text-brand tabular-nums">3</span>
                            <div>
                                <p class="font-bold text-ink text-pretty">Community Q&amp;A e continuità di studio</p>
                                <p class="mt-0.5 text-xs text-muted text-pretty">Risolvi dubbi d'esame con risposte verificate, streak giornaliere, badge e classifiche.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </section>
    </div>
@endsection
