@extends('layouts.guest')

@section('title', 'Benvenuto su RecApp')
@section('full_bleed', '1')

@section('header')
    <header class="sticky top-0 z-20 border-b border-line bg-panel">
        <div class="mx-auto flex h-[56px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="inline-flex min-h-9 items-center rounded-md" aria-label="RecApp Home">
                    <x-ui.brand />
                </a>
                <span class="hidden h-4 w-px bg-line sm:inline-block" aria-hidden="true"></span>
                <span class="hidden text-xs font-medium text-muted sm:inline">Politecnico di Bari</span>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-grid size-8 place-items-center rounded-md text-muted transition-colors duration-120 hover:bg-surface-subtle hover:text-ink"
                    :aria-label="$store.recapp.darkMode ? 'Attiva tema chiaro' : 'Attiva tema scuro di studio'"
                    :aria-pressed="$store.recapp.darkMode.toString()"
                    x-on:click="$store.recapp.toggleDarkMode()"
                >
                    <span x-show="$store.recapp.darkMode" x-cloak><x-ui.icon name="sun" :size="16" /></span>
                    <span x-show="!$store.recapp.darkMode"><x-ui.icon name="moon" :size="16" /></span>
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
    {{-- Intestazione principale sobria con specifiche fattuali --}}
    <section class="border-b border-line bg-panel">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8 lg:py-24">
            <div class="grid items-end gap-10 lg:grid-cols-[1.35fr_0.65fr] lg:gap-12">
                <div>
                    <h1 class="max-w-[19ch] text-[clamp(2rem,4vw,3.15rem)] leading-[1.1] font-semibold tracking-[-0.03em] text-balance text-ink">
                        Studio attivo e materiali condivisi per il Politecnico di Bari.
                    </h1>
                    <p class="mt-5 max-w-[58ch] text-[15px] leading-relaxed text-pretty text-muted sm:text-base">
                        Organizza dispense ed esercizi dei tuoi insegnamenti in piani di studio sequenziali sui PDF, verifica la preparazione con quiz di richiamo attivo e programma i ripassi con Spaced Retrieval.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-2.5">
                        @auth
                            <x-ui.button variant="primary" :href="route('dashboard')" class="px-4 py-2">
                                Vai alla dashboard
                            </x-ui.button>
                            <x-ui.button variant="secondary" :href="route('materials.subjects')" class="px-4 py-2">
                                Esplora le materie
                            </x-ui.button>
                        @else
                            <x-ui.button variant="primary" :href="route('identity.register')" class="px-4 py-2">
                                Registrati con @studenti.poliba.it
                            </x-ui.button>
                            <x-ui.button variant="secondary" :href="route('identity.login')" class="px-4 py-2">
                                Accedi
                            </x-ui.button>
                        @endauth
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-x-6 gap-y-4 border-t border-line pt-6 text-xs lg:grid-cols-1 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8">
                    <div>
                        <dt class="text-muted">Accesso istituzionale</dt>
                        <dd class="mt-0.5 font-mono text-[13px] font-medium text-ink">@studenti.poliba.it</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Formati supportati</dt>
                        <dd class="mt-0.5 font-mono text-[13px] font-medium text-ink">PDF, DOCX, PPTX, PNG, JPG</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Verifica quiz</dt>
                        <dd class="mt-0.5 text-[13px] font-medium text-ink tabular-nums">Soglia 75% lato server</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Corsi del CdL</dt>
                        <dd class="mt-0.5 text-[13px] font-medium text-ink">Iscrizione automatica + esami a scelta</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    {{-- Struttura funzionale a 4 colonne con filetti netti --}}
    <section aria-labelledby="modules-heading" class="border-b border-line bg-surface">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <h2 id="modules-heading" class="text-base font-semibold tracking-[-0.015em] text-ink">
                Moduli della piattaforma
            </h2>

            <div class="mt-6 grid divide-y divide-line overflow-hidden rounded-lg border border-line bg-panel md:grid-cols-2 md:divide-x lg:grid-cols-4 lg:divide-y-0">
                <div class="flex flex-col justify-between p-5">
                    <div>
                        <x-ui.icon name="folder-open" :size="18" class="text-ink" />
                        <h3 class="mt-4 text-sm font-semibold text-ink">Archivio per insegnamento</h3>
                        <p class="mt-1.5 text-[13px] leading-relaxed text-muted">
                            Dispense, appunti, slide ed esercizi svolti filtrabili per corso, tipologia e anno accademico.
                        </p>
                    </div>
                    <p class="mt-5 border-t border-line pt-3 text-xs text-muted">Validazione MIME e quota giornaliera</p>
                </div>

                <div class="flex flex-col justify-between p-5">
                    <div>
                        <x-ui.icon name="layers-3" :size="18" class="text-ink" />
                        <h3 class="mt-4 text-sm font-semibold text-ink">Piani sequenziali PDF</h3>
                        <p class="mt-1.5 text-[13px] leading-relaxed text-muted">
                            Lettura guidata con salvataggio della pagina e sblocco automatico del materiale successivo.
                        </p>
                    </div>
                    <p class="mt-5 border-t border-line pt-3 text-xs text-muted">Clonabili tra studenti dello stesso corso</p>
                </div>

                <div class="flex flex-col justify-between p-5">
                    <div>
                        <x-ui.icon name="clock-3" :size="18" class="text-ink" />
                        <h3 class="mt-4 text-sm font-semibold text-ink">Quiz e Spaced Retrieval</h3>
                        <p class="mt-1.5 text-[13px] leading-relaxed text-muted">
                            Domande a risposta multipla o aperta con calcolo deterministico delle scadenze di ripasso.
                        </p>
                    </div>
                    <p class="mt-5 border-t border-line pt-3 text-xs text-muted">Storico tentativi e media per corso</p>
                </div>

                <div class="flex flex-col justify-between p-5">
                    <div>
                        <x-ui.icon name="messages-square" :size="18" class="text-ink" />
                        <h3 class="mt-4 text-sm font-semibold text-ink">Community Q&amp;A</h3>
                        <p class="mt-1.5 text-[13px] leading-relaxed text-muted">
                            Discussioni dedicate ai singoli insegnamenti con allegati, risposte verificate e stato risolto.
                        </p>
                    </div>
                    <p class="mt-5 border-t border-line pt-3 text-xs text-muted">Soluzione fissabile dall'autore</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Sequenza reale del flusso di studio --}}
    <section aria-labelledby="workflow-heading" class="bg-panel">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="workflow-heading" class="text-base font-semibold tracking-[-0.015em] text-ink">
                        Flusso di preparazione all'esame
                    </h2>
                    <p class="mt-1 text-[13px] text-muted">
                        Ogni avanzamento è registrato lato server e sincronizzato con la tua dashboard personale.
                    </p>
                </div>
                @guest
                    <a href="{{ route('identity.register') }}" class="text-[13px] font-medium text-accent hover:underline">
                        Crea il tuo account studente
                    </a>
                @endguest
            </div>

            <ol class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <li class="border-t border-line-strong pt-4">
                    <span class="font-mono text-xs text-muted">01</span>
                    <h3 class="mt-2 text-sm font-semibold text-ink">Registrazione istituzionale</h3>
                    <p class="mt-1 text-[13px] leading-relaxed text-muted">
                        Seleziona il Corso di Laurea al Politecnico di Bari per attivare subito gli insegnamenti obbligatori.
                    </p>
                </li>
                <li class="border-t border-line-strong pt-4">
                    <span class="font-mono text-xs text-muted">02</span>
                    <h3 class="mt-2 text-sm font-semibold text-ink">Selezione dei materiali</h3>
                    <p class="mt-1 text-[13px] leading-relaxed text-muted">
                        Consulta dispense ed esercizi del corso o crea un piano di studio ordinato per argomenti.
                    </p>
                </li>
                <li class="border-t border-line-strong pt-4">
                    <span class="font-mono text-xs text-muted">03</span>
                    <h3 class="mt-2 text-sm font-semibold text-ink">Lettura e verifica attiva</h3>
                    <p class="mt-1 text-[13px] leading-relaxed text-muted">
                        Completa i PDF e supera i quiz associati per consolidare i concetti e sbloccare i passi successivi.
                    </p>
                </li>
                <li class="border-t border-line-strong pt-4">
                    <span class="font-mono text-xs text-muted">04</span>
                    <h3 class="mt-2 text-sm font-semibold text-ink">Ripasso programmato</h3>
                    <p class="mt-1 text-[13px] leading-relaxed text-muted">
                        Segui le scadenze Spaced Retrieval in dashboard e chiarisci eventuali dubbi nella community del corso.
                    </p>
                </li>
            </ol>
        </div>
    </section>
@endsection
