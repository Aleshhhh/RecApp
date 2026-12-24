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
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2 focus:font-bold focus:text-white focus:shadow-lg">
        Salta al contenuto principale
    </a>

    <div
        class="min-h-dvh lg:grid"
        :class="$store.recapp.compact ? 'lg:grid-cols-[76px_minmax(0,1fr)]' : 'lg:grid-cols-[238px_minmax(0,1fr)]'"
    >
        <aside class="sticky top-0 hidden h-dvh flex-col border-r border-line bg-white lg:flex" aria-label="Navigazione principale">
            <x-recapp.sidebar />
        </aside>

        <x-ui.modal title="Navigazione" open-expr="$store.recapp.mobileOpen" close-expr="$store.recapp.mobileOpen = false">
            <aside class="flex flex-col" aria-label="Navigazione mobile">
                <x-recapp.sidebar :mobile="true" />
            </aside>
        </x-ui.modal>

        <div class="min-w-0 flex flex-col">
            <x-recapp.topbar />

            <main id="main-content" class="mx-auto w-full max-w-[1530px] flex-1 px-4 py-6 sm:px-7 lg:px-8 lg:py-7">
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
