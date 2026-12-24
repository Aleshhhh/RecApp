@extends('layouts.guest')

@section('title', 'Benvenuto su RecApp')
@section('full_bleed', '1')

@section('header')
    <header class="sticky top-0 z-20 border-b border-line/80 bg-panel/85 backdrop-blur-md">
        <div class="mx-auto flex h-[68px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-lg" aria-label="RecApp Home">
                <x-ui.brand />
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-grid min-h-10 min-w-10 place-items-center rounded-lg text-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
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
        {{-- Prima schermata: tesi editoriale + anteprima sessione attiva su blueprint PoliBa --}}
        <section class="grid items-center gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:gap-14">
            <div>
                <h1 class="font-display text-[clamp(2.4rem,4.8vw,3.85rem)] leading-[1.05] font-bold tracking-[-0.03em] text-balance text-ink">
                    Trasforma gli appunti del Politecnico in studio attivo.
                </h1>
                <p class="mt-5 max-w-[54ch] text-base leading-relaxed text-pretty text-muted sm:text-[17px]">
                    RecApp organizza dispense ed esercizi dei tuoi insegnamenti in piani di studio sequenziali sui PDF, con quiz di richiamo attivo, ripasso Spaced Retrieval e Q&amp;A di corso.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @auth
                        <x-ui.button variant="primary" :href="route('dashboard')" class="px-5">
                            Vai alla tua dashboard
                        </x-ui.button>
                        <x-ui.button variant="secondary" :href="route('materials.subjects')" class="px-5">
                            Esplora le materie
                        </x-ui.button>
                    @else
                        <x-ui.button variant="primary" :href="route('identity.register')" class="px-5">
                            Registrati con @studenti.poliba.it
                        </x-ui.button>
                        <x-ui.button variant="secondary" :href="route('identity.login')" class="px-5">
                            Accedi al tuo account
                        </x-ui.button>
                    @endauth
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-line pt-5 text-xs text-muted">
                    <span class="inline-flex items-center gap-2 font-medium text-ink">
                        <x-ui.icon name="graduation-cap" :size="15" class="text-brand" />
                        Riservato a @studenti.poliba.it
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <x-ui.icon name="check" :size="14" class="text-success" />
                        Iscrizione automatica agli insegnamenti del tuo CdL
                    </span>
                </div>
            </div>

            {{-- Pezzo focale: anteprima di una sessione di studio attiva su griglia blueprint --}}
            <aside
                aria-label="Anteprima dimostrativa di una sessione di studio su RecApp"
                class="recapp-blueprint-grid recapp-sheet-shadow overflow-hidden rounded-2xl border border-blueprint-line/70 p-5 text-blueprint-ink sm:p-6"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-display text-lg font-bold tracking-[-0.02em] text-blueprint-ink">
                            Algoritmi e Strutture Dati
                        </h2>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-blueprint-muted tabular-nums">
                            <span class="rounded-full bg-white/14 px-2.5 py-0.5 font-semibold text-blueprint-ink">INF-101</span>
                            <span>12 CFU</span>
                            <span>Piano sequenziale</span>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-blueprint-deep/75 px-2.5 py-1 text-[11px] font-medium text-blueprint-muted ring-1 ring-white/15">
                        Anteprima dimostrativa
                    </span>
                </div>

                {{-- Avanzamento PDF --}}
                <div class="mt-5 rounded-xl bg-blueprint-deep/65 p-4 ring-1 ring-white/15">
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <span class="font-semibold text-blueprint-ink">Dispensa: Alberi bilanciati e rotazioni</span>
                        <span class="shrink-0 whitespace-nowrap font-semibold text-blueprint-accent tabular-nums">pag. 14 / 22</span>
                    </div>
                    <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-white/15">
                        <div class="h-full rounded-full bg-blueprint-accent recapp-w-64"></div>
                    </div>
                </div>

                {{-- Carta Quiz di richiamo attivo --}}
                <div class="mt-4 rounded-xl bg-panel p-4 text-ink shadow-md">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-brand">Verifica attiva</span>
                        <span class="rounded-full bg-success-soft px-2.5 py-0.5 font-semibold text-success tabular-nums">Soglia 75%</span>
                    </div>
                    <p class="mt-2.5 font-display text-sm leading-snug font-bold text-ink">
                        Qual è la complessità nel caso peggiore della ricerca in un albero AVL?
                    </p>
                    <div class="mt-3 grid gap-2 text-xs">
                        <div class="flex items-center justify-between rounded-lg border border-success-border bg-success-soft px-3 py-2 font-semibold text-success">
                            <span>O(log n), garantita dal fattore di bilanciamento</span>
                            <x-ui.icon name="check" :size="14" />
                        </div>
                        <div class="rounded-lg border border-line bg-surface px-3 py-2 text-muted">
                            <span>O(n), come in un albero binario non bilanciato</span>
                        </div>
                    </div>
                </div>

                {{-- Scadenza Spaced Retrieval --}}
                <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-white/10 px-4 py-3 text-xs ring-1 ring-white/15">
                    <span class="inline-flex min-w-0 items-center gap-2 font-medium text-blueprint-ink">
                        <x-ui.icon name="clock-3" :size="14" class="shrink-0 text-blueprint-accent" />
                        <span class="truncate">Ripasso Spaced Retrieval calcolato dal server</span>
                    </span>
                    <span class="shrink-0 font-semibold text-blueprint-accent tabular-nums">Tra 3 giorni</span>
                </div>
            </aside>
        </section>

        {{-- Come funziona lo studio su RecApp: griglia editoriale --}}
        <section aria-labelledby="workflow-heading" class="mt-16 lg:mt-24">
            <div class="max-w-xl">
                <h2 id="workflow-heading" class="font-display text-2xl font-bold tracking-[-0.025em] text-ink sm:text-3xl">
                    Progettato per preparare gli esami, non per accumulare file.
                </h2>
                <p class="mt-2.5 text-sm leading-relaxed text-muted">
                    Ogni materiale caricato dai colleghi diventa parte di un percorso verificabile con ripassi cadenzati e confronto diretto sul corso.
                </p>
            </div>

            <div class="mt-8 grid gap-5 lg:grid-cols-3">
                <article class="recapp-sheet-shadow flex flex-col justify-between rounded-2xl border border-line bg-panel p-6">
                    <div>
                        <span class="grid size-10 place-items-center rounded-xl bg-brand-soft text-brand">
                            <x-ui.icon name="folder-open" :size="20" />
                        </span>
                        <h3 class="mt-4 font-display text-lg font-bold tracking-[-0.015em] text-ink">
                            Archivio organizzato per insegnamento
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted text-pretty">
                            Dispense, appunti, slide ed esercizi svolti filtrabili per corso, tipologia e anno accademico, con validazione lato server dei file caricati.
                        </p>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-1.5 border-t border-line pt-4">
                        <x-ui.pill tone="info">PDF</x-ui.pill>
                        <x-ui.pill tone="neutral">DOCX</x-ui.pill>
                        <x-ui.pill tone="neutral">PPTX</x-ui.pill>
                        <x-ui.pill tone="neutral">PNG / JPG</x-ui.pill>
                    </div>
                </article>

                <article class="recapp-sheet-shadow flex flex-col justify-between rounded-2xl border border-line bg-panel p-6">
                    <div>
                        <span class="grid size-10 place-items-center rounded-xl bg-success-soft text-success">
                            <x-ui.icon name="layers-3" :size="20" />
                        </span>
                        <h3 class="mt-4 font-display text-lg font-bold tracking-[-0.015em] text-ink">
                            Piani sequenziali e Spaced Retrieval
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted text-pretty">
                            Leggi ogni documento con salvataggio di pagina, sblocca lo step successivo al completamento e ripassa i quiz alle scadenze calcolate automaticamente.
                        </p>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-1.5 border-t border-line pt-4">
                        <x-ui.pill tone="success">Sblocco sequenziale</x-ui.pill>
                        <x-ui.pill tone="warning">Spaced Retrieval</x-ui.pill>
                    </div>
                </article>

                <article class="recapp-sheet-shadow flex flex-col justify-between rounded-2xl border border-line bg-panel p-6">
                    <div>
                        <span class="grid size-10 place-items-center rounded-xl bg-warning-soft text-warning">
                            <x-ui.icon name="messages-square" :size="20" />
                        </span>
                        <h3 class="mt-4 font-display text-lg font-bold tracking-[-0.015em] text-ink">
                            Community Q&amp;A e continuità
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted text-pretty">
                            Chiarisci i dubbi d'esame con gli studenti dello stesso insegnamento, fissa le risposte risolutive e monitora costanza, badge e classifiche.
                        </p>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-1.5 border-t border-line pt-4">
                        <x-ui.pill tone="info">Q&amp;A di corso</x-ui.pill>
                        <x-ui.pill tone="neutral">Streak e badge</x-ui.pill>
                    </div>
                </article>
            </div>
        </section>
    </div>
@endsection
