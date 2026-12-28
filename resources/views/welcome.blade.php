@extends('layouts.guest')

@section('title', 'Benvenuto su RecApp')
@section('container_width', 'max-w-6xl')

@section('content')
    <div class="grid gap-12 sm:gap-16">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center" aria-label="RecApp Home">
                <x-ui.brand />
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted transition-colors hover:bg-brand-soft hover:text-brand"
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

        <section class="recapp-squared relative isolate -mt-6 overflow-hidden rounded-3xl border border-brand/20 bg-brand-soft p-6 sm:-mt-8 sm:p-10 lg:p-12">
            <div class="grid items-center gap-10 lg:grid-cols-[1.1fr_1fr]">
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

                    <p class="mt-5 max-w-lg text-pretty text-muted">
                        Per gli studenti del Politecnico di Bari. Quando ti registri trovi già gli insegnamenti del tuo Corso di Laurea.
                    </p>
                </div>

                <figure class="rounded-2xl border border-brand/20 bg-panel p-5 sm:p-6">
                    <h2 class="font-display text-lg leading-snug font-extrabold tracking-[-.025em] text-balance">Quanto resta di quello che studi</h2>
                    <x-recapp.memory-curve class="mt-4" />
                    <figcaption class="mt-3 text-pretty text-muted">
                        RecApp ti riporta sul quiz dopo 3, 7, 14 e 30 giorni, poco prima che tu dimentichi. Andamento indicativo.
                    </figcaption>
                </figure>
            </div>
        </section>

        <section aria-labelledby="come-funziona">
            <h2 id="come-funziona" class="font-display text-3xl font-extrabold tracking-[-0.03em]">Come funziona</h2>
            <ul class="mt-6 grid gap-x-6 gap-y-10 md:grid-cols-3">
                <li>
                    <div aria-hidden="true" class="relative isolate h-52 overflow-hidden rounded-2xl border border-line bg-panel">
                        @foreach ([[5, 'Analisi Matematica', '-top-4 -left-6 -rotate-6'], [3, 'Scienza delle Costruzioni', 'top-2 -right-16 rotate-8'], [0, 'Reti di Telecomunicazioni', 'top-20 left-14 -rotate-3']] as [$tone, $course, $place])
                            <div class="absolute w-60 {{ $place }}">
                                <x-recapp.course-cover :id="$tone" :name="$course" class="h-40 p-4 pl-8 shadow-lg">
                                    <span class="block font-display text-sm leading-tight font-extrabold tracking-[-.02em] text-balance">{{ $course }}</span>
                                </x-recapp.course-cover>
                            </div>
                        @endforeach
                    </div>
                    <h3 class="mt-4 font-display text-lg font-extrabold tracking-[-.025em]">Un quaderno per ogni materia</h3>
                    <p class="mt-1 text-pretty text-muted">Dispense, appunti, slide ed esercizi svolti, divisi per insegnamento e anno accademico.</p>
                </li>
                <li>
                    <div aria-hidden="true" class="grid h-52 content-center rounded-2xl border border-line bg-panel px-4">
                        <ol class="recapp-path">
                            @foreach ([['Modello ISO/OSI', 'Completato, quiz all’86%', 'done'], ['Livello di collegamento', 'Sei a pagina 12 di 30', 'now'], ['Livello di rete', 'Bloccato', 'locked']] as [$step, $note, $state])
                                <li @class(['flex items-start gap-3 rounded-xl px-2 py-2', 'is-done' => $state === 'done', 'bg-brand-soft' => $state === 'now'])>
                                    <span @class([
                                        'relative z-1 grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold',
                                        'bg-success-soft text-success' => $state === 'done',
                                        'bg-brand text-white dark:bg-indigo-600' => $state === 'now',
                                        'bg-surface text-muted ring-1 ring-line ring-inset' => $state === 'locked',
                                    ])>
                                        @if ($state === 'now')
                                            2
                                        @else
                                            <x-ui.icon :name="$state === 'done' ? 'check' : 'lock-keyhole'" :size="14" />
                                        @endif
                                    </span>
                                    <span class="min-w-0 pt-1">
                                        <strong class="block leading-snug {{ $state === 'now' ? 'text-brand-ink' : '' }}">{{ $step }}</strong>
                                        <span class="mt-0.5 block text-xs text-muted">{{ $note }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    <h3 class="mt-4 font-display text-lg font-extrabold tracking-[-.025em]">Un passo apre il successivo</h3>
                    <p class="mt-1 text-pretty text-muted">Leggi il PDF, supera il quiz e sblocchi la tappa dopo. RecApp ti dice quando ripassare.</p>
                </li>
                <li>
                    <div aria-hidden="true" class="grid h-52 content-center gap-3 overflow-hidden rounded-2xl border border-line bg-panel px-4">
                        <div class="flex items-end gap-2.5">
                            <x-ui.avatar name="Marta Lisi" size="size-8 text-xs" />
                            <p class="max-w-[85%] rounded-2xl rounded-bl-md bg-surface px-3.5 py-2.5">Perché TCP usa tre messaggi per aprire la connessione, e non due?</p>
                        </div>
                        <div class="flex flex-row-reverse items-end gap-2.5">
                            <x-ui.avatar name="Paolo Greco" size="size-8 text-xs" />
                            <div class="max-w-[85%] rounded-2xl rounded-br-md bg-success-soft px-3.5 py-2.5">
                                <p>Perché ognuno dei due deve sapere che l’altro ha ricevuto il suo numero iniziale.</p>
                                <p class="mt-1.5 flex items-center gap-1.5 text-xs font-bold text-success">
                                    <x-ui.icon name="check" :size="13" :stroke-width="2.6" />
                                    Soluzione
                                </p>
                            </div>
                        </div>
                    </div>
                    <h3 class="mt-4 font-display text-lg font-extrabold tracking-[-.025em]">I dubbi si risolvono insieme</h3>
                    <p class="mt-1 text-pretty text-muted">Chiedi ai colleghi del tuo corso e segna la risposta che ti ha aiutato: resta lì per chi viene dopo.</p>
                </li>
            </ul>
        </section>

        <section class="flex flex-wrap items-center gap-x-10 gap-y-6 border-t border-line pt-10">
            <div class="min-w-60 flex-1">
                <h2 class="font-display text-2xl font-extrabold tracking-[-0.03em] text-ink">Lo studio lascia il segno</h2>
                <p class="mt-1.5 max-w-[42ch] text-pretty text-muted">
                    Costanza, quiz superati, risposte utili ai colleghi: ogni traguardo diventa un badge da tenere.
                </p>
            </div>
            <ul class="flex gap-1 sm:gap-4" aria-hidden="true">
                @foreach (['costanza-5', 'lettore-attivo', 'tutor', 'maestro-del-ripasso', 'costanza-100'] as $slug)
                    <li class="group">
                        <x-recapp.badge-pin :badge="['slug' => $slug, 'icon_key' => 'star']" :size="104" class="max-sm:size-14" />
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
