<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'RecApp') — {{ config('app.name', 'RecApp') }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])
    @endif

    @stack('styles')
</head>
<body class="recapp-vellum-grid min-h-dvh font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:font-semibold focus:text-brand-contrast focus:shadow-lg">
        Salta al contenuto principale
    </a>

    <main id="main-content" class="recapp-enter flex min-h-dvh items-center justify-center p-4 sm:p-6 lg:p-8">
        <div class="recapp-sheet-shadow mx-auto grid w-full max-w-[1080px] overflow-hidden rounded-2xl border border-line bg-panel lg:min-h-[640px] lg:grid-cols-[0.95fr_1.05fr]">
            <aside class="recapp-blueprint-grid flex flex-col justify-between gap-8 p-6 text-blueprint-ink sm:p-8 lg:p-11">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-lg focus-visible:outline-blueprint-accent">
                        <x-ui.brand tone="blueprint" />
                    </a>
                    <button
                        type="button"
                        class="inline-grid min-h-10 min-w-10 place-items-center rounded-lg bg-white/10 text-blueprint-ink transition-colors duration-150 hover:bg-white/20 focus-visible:outline-blueprint-accent"
                        :aria-label="$store.recapp.darkMode ? 'Attiva tema chiaro' : 'Attiva tema scuro di studio'"
                        :aria-pressed="$store.recapp.darkMode.toString()"
                        x-on:click="$store.recapp.toggleDarkMode()"
                    >
                        <span x-show="$store.recapp.darkMode" x-cloak><x-ui.icon name="sun" :size="18" /></span>
                        <span x-show="!$store.recapp.darkMode"><x-ui.icon name="moon" :size="18" /></span>
                    </button>
                </div>

                <div class="hidden lg:block">
                    <p class="font-display text-4xl leading-[1.08] font-bold tracking-[-0.03em] text-balance text-blueprint-ink">
                        Studiare insieme, un esame alla volta.
                    </p>
                    <p class="mt-4 max-w-[38ch] text-[15px] leading-relaxed text-pretty text-blueprint-muted">
                        Dispense organizzate per corso, piani di studio sequenziali sui PDF, quiz di richiamo attivo e Spaced Retrieval per gli studenti del Politecnico di Bari.
                    </p>

                    <div class="mt-8 space-y-3 rounded-xl border border-white/15 bg-blueprint-deep/55 p-4 text-sm text-blueprint-ink/95 backdrop-blur-xs">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-lg bg-white/12 text-blueprint-accent">
                                <x-ui.icon name="graduation-cap" :size="15" />
                            </span>
                            <div>
                                <p class="font-semibold">Corsi sincronizzati al tuo CdL</p>
                                <p class="text-xs text-blueprint-muted">Iscrizione automatica agli insegnamenti obbligatori con email istituzionale.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-lg bg-white/12 text-blueprint-accent">
                                <x-ui.icon name="layers-3" :size="15" />
                            </span>
                            <div>
                                <p class="font-semibold">Progressione verificata lato server</p>
                                <p class="text-xs text-blueprint-muted">Sblocco sequenziale dei PDF, quiz con soglia 75% e ripassi programmati.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="hidden text-xs font-medium text-blueprint-muted lg:block">
                    Politecnico di Bari, accesso riservato agli studenti
                </div>
            </aside>

            <div class="grid content-center p-6 sm:p-10 lg:p-12">
                @include('layouts.partials.flash')
                <h1 class="font-display text-2xl font-bold tracking-[-0.025em] text-balance text-ink sm:text-[1.85rem]">@yield('auth_title')</h1>
                <p class="mt-2 mb-7 text-sm leading-relaxed text-pretty text-muted">@yield('auth_description')</p>
                @yield('content')
            </div>
        </div>
    </main>

    @stack('scripts')
</body>
</html>
