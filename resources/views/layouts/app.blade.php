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
<body class="min-h-dvh bg-canvas font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:font-semibold focus:text-brand-contrast focus:shadow-lg">
        Salta al contenuto principale
    </a>

    <div
        class="min-h-dvh lg:grid"
        :class="$store.recapp.compact ? 'lg:grid-cols-[72px_minmax(0,1fr)]' : 'lg:grid-cols-[244px_minmax(0,1fr)]'"
    >
        <aside class="sticky top-0 hidden h-dvh flex-col bg-rail text-rail-ink lg:flex" aria-label="Navigazione principale">
            <x-recapp.sidebar />
        </aside>

        <dialog
            x-data
            x-effect="if ($store.recapp.mobileOpen) { if (!$el.open) $el.showModal(); } else { if ($el.open) $el.close(); }"
            x-on:cancel.prevent="$store.recapp.mobileOpen = false"
            x-on:click="if ($event.target === $el) { $store.recapp.mobileOpen = false; }"
            aria-label="Navigazione principale mobile"
            class="m-0 h-dvh max-h-dvh w-[min(86vw,296px)] overflow-y-auto border-r border-rail-line bg-rail p-0 text-rail-ink shadow-2xl backdrop:bg-ink/45 backdrop:backdrop-blur-[2px] lg:hidden"
        >
            <aside class="flex min-h-full flex-col" aria-label="Navigazione mobile">
                <x-recapp.sidebar :mobile="true" />
            </aside>
        </dialog>

        <div class="flex min-w-0 flex-col bg-panel lg:my-2.5 lg:mr-2.5 lg:rounded-2xl lg:border lg:border-line lg:recapp-sheet-shadow">
            <x-recapp.topbar />

            <main id="main-content" class="recapp-enter mx-auto w-full max-w-[1360px] flex-1 px-4 py-6 sm:px-7 lg:px-10 lg:py-8">
                @include('layouts.partials.flash')

                @yield('content')
            </main>

            @include('layouts.partials.footer')
        </div>
    </div>

    <x-recapp.global-modals />

    @stack('scripts')
</body>
</html>
