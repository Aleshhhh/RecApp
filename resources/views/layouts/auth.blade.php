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
<body class="min-h-dvh bg-surface font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-brand focus:px-4 focus:py-2 focus:font-semibold focus:text-brand-contrast focus:shadow-lg">
        Salta al contenuto principale
    </a>

    <main id="main-content" class="min-h-dvh p-4 sm:p-6 lg:p-8">
        <div class="mx-auto grid max-w-[1120px] overflow-hidden rounded-lg border border-line bg-panel lg:min-h-[calc(100dvh-64px)] lg:grid-cols-[1fr_1.12fr]">
            <aside class="flex flex-col justify-between gap-8 border-b border-rail-line bg-rail p-6 text-rail-ink sm:p-8 lg:border-r lg:border-b-0 lg:p-10">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-md focus-visible:outline-rail-accent">
                        <x-ui.brand tone="rail" />
                    </a>
                    <button
                        type="button"
                        class="inline-grid min-h-11 min-w-11 place-items-center rounded-md text-rail-muted transition-colors duration-150 hover:bg-rail-hover hover:text-rail-ink focus-visible:outline-rail-accent"
                        :aria-label="$store.recapp.darkMode ? 'Attiva tema chiaro' : 'Attiva tema scuro di studio'"
                        :aria-pressed="$store.recapp.darkMode.toString()"
                        x-on:click="$store.recapp.toggleDarkMode()"
                    >
                        <span x-show="$store.recapp.darkMode" x-cloak><x-ui.icon name="sun" :size="18" /></span>
                        <span x-show="!$store.recapp.darkMode"><x-ui.icon name="moon" :size="18" /></span>
                    </button>
                </div>

                <div class="hidden lg:block">
                    <p class="font-editorial text-4xl leading-[1.12] font-semibold tracking-[-0.025em] text-balance text-rail-ink">
                        Studiare insieme, un passo alla volta.
                    </p>
                    <p class="mt-4 max-w-[42ch] text-sm leading-relaxed text-pretty text-rail-muted">
                        Dispense, quiz di richiamo attivo e percorsi sequenziali per preparare gli esami durante il semestre.
                    </p>

                    <ul class="mt-8 divide-y divide-rail-line border-y border-rail-line text-xs text-rail-muted">
                        <li class="flex items-center gap-3 py-3">
                            <x-ui.icon name="graduation-cap" :size="16" class="shrink-0 text-rail-accent" />
                            <span>Iscrizione automatica agli insegnamenti del proprio CdL</span>
                        </li>
                        <li class="flex items-center gap-3 py-3">
                            <x-ui.icon name="layers-3" :size="16" class="shrink-0 text-rail-accent" />
                            <span>Sblocco sequenziale PDF e ripasso Spaced Retrieval</span>
                        </li>
                        <li class="flex items-center gap-3 py-3">
                            <x-ui.icon name="messages-square" :size="16" class="shrink-0 text-rail-accent" />
                            <span>Q&amp;A di corso con soluzioni verificate dall'autore</span>
                        </li>
                    </ul>
                </div>

                <div class="hidden text-xs font-medium text-rail-muted lg:block">
                    Politecnico di Bari &middot; Accesso istituzionale
                </div>
            </aside>

            <div class="grid content-center p-6 sm:p-10 lg:p-12">
                @include('layouts.partials.flash')
                <h1 class="font-display text-2xl font-bold tracking-[-0.02em] text-balance text-ink sm:text-3xl">@yield('auth_title')</h1>
                <p class="mt-2 mb-6 text-sm text-pretty text-muted">@yield('auth_description')</p>
                @yield('content')
            </div>
        </div>
    </main>

    @stack('scripts')
</body>
</html>
