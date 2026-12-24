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
<body class="flex min-h-dvh flex-col bg-canvas font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-brand focus:px-4 focus:py-2 focus:font-medium focus:text-brand-contrast">
        Salta al contenuto principale
    </a>

    <header class="border-b border-line bg-panel">
        <div class="mx-auto flex h-[56px] max-w-5xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="inline-flex min-h-9 items-center rounded-md">
                <x-ui.brand />
            </a>
            <div class="flex items-center gap-3">
                <span class="hidden text-xs text-muted sm:inline">Politecnico di Bari</span>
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
            </div>
        </div>
    </header>

    <main id="main-content" class="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full @yield('auth_width', 'max-w-[420px]')">
            <div class="rounded-lg border border-line bg-panel p-6 sm:p-8">
                @include('layouts.partials.flash')
                <h1 class="text-xl font-semibold tracking-[-0.02em] text-ink">@yield('auth_title')</h1>
                <p class="mt-1.5 mb-6 text-[13px] leading-relaxed text-muted">@yield('auth_description')</p>
                @yield('content')
            </div>

            <p class="mt-5 text-center text-xs text-muted">
                Accesso riservato agli studenti del Politecnico di Bari (<span class="font-mono">@studenti.poliba.it</span>)
            </p>
        </div>
    </main>

    @stack('scripts')
</body>
</html>
