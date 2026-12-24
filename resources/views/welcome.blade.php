@extends('layouts.guest')

@section('title', 'Benvenuto su RecApp')
@section('full_bleed', '1')

@section('header')
    <header class="sticky top-0 z-20 border-b border-line bg-panel">
        <div class="mx-auto flex h-[64px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-md" aria-label="RecApp Home">
                <x-ui.brand />
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-grid min-h-11 min-w-11 place-items-center rounded-md text-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
                    :aria-label="$store.recapp.darkMode ? 'Attiva tema chiaro' : 'Attiva tema scuro di studio'"
                    :aria-pressed="$store.recapp.darkMode.toString()"
                    x-on:click="$store.recapp.toggleDarkMode()"
                >
                    <span x-show="$store.recapp.darkMode" x-cloak><x-ui.icon name="sun" :size="18" /></span>
                    <span x-show="!$store.recapp.darkMode"><x-ui.icon name="moon" :size="18" /></span>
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
        </div>
    </header>
@endsection

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
        {{-- Prima schermata: spread editoriale + folio dimostrativo verde-bottiglia --}}
        <section class="grid items-start gap-12 lg:grid-cols-[1.15fr_0.85fr] lg:gap-14">
            <div class="pt-1 lg:pt-4">
                <h1 class="font-editorial text-[clamp(2.25rem,4.4vw,3.5rem)] leading-[1.08] font-semibold tracking-[-0.025em] text-balance text-ink">
                    Trasforma gli appunti del Politecnico in studio attivo.
                </h1>
                <p class="mt-5 max-w-[60ch] text-base leading-relaxed text-pretty text-muted sm:text-[17px]">
                    RecApp riunisce i materiali dei tuoi insegnamenti in piani di studio sequenziali con verifica sui PDF, quiz di richiamo attivo, ripasso distribuito (Spaced Retrieval) e Q&amp;A di corso.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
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

                <p class="mt-5 border-t border-line pt-4 text-xs leading-relaxed text-pretty text-muted">
                    Accesso riservato agli studenti del Politecnico di Bari (<span class="font-mono font-medium text-ink">@studenti.poliba.it</span>) con iscrizione automatica agli insegnamenti del proprio Corso di Laurea.
                </p>
            </div>

            {{-- Specimen del registro di studio (dati illustrativi) --}}
            <aside
                aria-label="Esempio dimostrativo di un piano di studio su RecApp"
                class="overflow-hidden rounded-lg border border-rail-line bg-rail text-rail-ink shadow-xl"
            >
                <div class="flex items-start justify-between gap-3 border-b border-rail-line px-5 py-4">
                    <div class="min-w-0">
                        <h2 class="font-sans text-base font-bold text-rail-ink">Algoritmi e Strutture Dati</h2>
                        <p class="mt-0.5 font-mono text-xs font-medium text-rail-accent">INF-101 · 12 CFU</p>
                    </div>
                    <span class="shrink-0 rounded border border-rail-line bg-rail-active px-2 py-0.5 text-[11px] font-medium text-rail-muted">
                        Esempio dimostrativo
                    </span>
                </div>

                <ol class="divide-y divide-rail-line text-sm">
                    <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="font-mono text-xs font-semibold text-rail-accent tabular-nums">01</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-rail-ink">Alberi bilanciati e rotazioni</p>
                                <p class="text-xs text-rail-muted">Dispensa PDF &middot; verifica completata</p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1 rounded border border-rail-line bg-rail-active px-2 py-0.5 text-xs font-semibold text-rail-ink">
                            <x-ui.icon name="check" :size="13" class="text-rail-accent" />
                            Completato
                        </span>
                    </li>

                    <li class="flex items-center justify-between gap-3 bg-rail-hover/80 px-5 py-3.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="font-mono text-xs font-semibold text-rail-ink tabular-nums">02</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-rail-ink">Complessità e tabelle hash</p>
                                <p class="text-xs text-rail-muted">PDF &middot; <span class="font-mono tabular-nums">pag. 14 / 22</span></p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded border border-rail-accent/50 bg-rail-active px-2 py-0.5 text-xs font-semibold text-rail-accent">
                            In corso
                        </span>
                    </li>

                    <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="font-mono text-xs font-semibold text-rail-muted tabular-nums">03</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-rail-ink/90">Quiz di verifica attiva</p>
                                <p class="text-xs text-rail-muted">Soglia superamento <span class="font-mono tabular-nums">75%</span></p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1 text-xs font-medium text-rail-muted">
                            <x-ui.icon name="lock-keyhole" :size="13" />
                            Sequenziale
                        </span>
                    </li>

                    <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="font-mono text-xs font-semibold text-rail-muted tabular-nums">04</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-rail-ink/90">Ripasso Spaced Retrieval</p>
                                <p class="text-xs text-rail-muted">Data calcolata dal server</p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1 text-xs font-medium text-rail-muted">
                            <x-ui.icon name="clock-3" :size="13" />
                            Programmato
                        </span>
                    </li>
                </ol>

                <div class="flex items-center justify-between gap-3 border-t border-rail-line bg-rail-hover/50 px-5 py-3 text-xs">
                    <span class="text-rail-muted">Progressione verificata lato server</span>
                    <span class="font-mono font-semibold text-rail-accent tabular-nums">25%</span>
                </div>
            </aside>
        </section>

        {{-- Ciclo di studio a tre colonne divise da filetto architettonico --}}
        <section aria-labelledby="workflow-heading" class="mt-16 border-t border-line pt-12 lg:mt-20">
            <h2 id="workflow-heading" class="font-editorial text-2xl font-semibold tracking-[-0.02em] text-ink">
                Come funziona il ciclo di studio
            </h2>
            <ul class="mt-8 grid gap-8 md:grid-cols-3 md:gap-0 md:divide-x md:divide-line">
                <li class="md:pr-8">
                    <h3 class="font-sans text-base font-bold text-ink">Archivio verificato per insegnamento</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted text-pretty">
                        Dispense, appunti, slide ed esercizi svolti organizzati per corso, tipologia e anno accademico.
                    </p>
                </li>
                <li class="md:px-8">
                    <h3 class="font-sans text-base font-bold text-ink">Piani sequenziali, quiz e Spaced&nbsp;Retrieval</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted text-pretty">
                        Sblocca il materiale successivo al completamento e ripassa alla scadenza calcolata automaticamente dal server.
                    </p>
                </li>
                <li class="md:pl-8">
                    <h3 class="font-sans text-base font-bold text-ink">Community Q&amp;A e continuità di studio</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted text-pretty">
                        Risolvi dubbi d'esame con soluzioni fissate dall'autore, streak giornaliere, badge e classifiche trasparenti.
                    </p>
                </li>
            </ul>
        </section>
    </div>
@endsection
