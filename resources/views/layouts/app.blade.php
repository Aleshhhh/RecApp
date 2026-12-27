<!DOCTYPE html>
<html lang="it"@if (request()->cookie('recapp_theme') === 'dark') data-theme="dark"@endif{{ request()->cookie('recapp_compact') === '1' ? ' data-compact' : '' }}>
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

    <div class="min-h-dvh lg:grid lg:grid-cols-[238px_minmax(0,1fr)] lg:compact:grid-cols-[76px_minmax(0,1fr)]">
        <aside class="sticky top-0 hidden h-dvh flex-col border-r border-line bg-panel lg:flex" aria-label="Navigazione principale">
            <x-recapp.sidebar />
        </aside>

        <dialog
            data-drawer
            x-data
            x-effect="if ($store.recapp.mobileOpen) { if (!$el.open) $el.showModal(); } else { if ($el.open) $el.close(); }"
            x-on:cancel.prevent="$store.recapp.mobileOpen = false"
            x-on:click="if ($event.target === $el) { $store.recapp.mobileOpen = false; }"
            aria-label="Navigazione principale mobile"
            class="m-0 h-dvh max-h-dvh w-[min(86vw,300px)] overflow-y-auto border-r border-line bg-panel p-0 text-ink shadow-xl backdrop:bg-black/50 lg:hidden"
        >
            <aside class="flex min-h-full flex-col" aria-label="Navigazione mobile">
                <x-recapp.sidebar :mobile="true" />
            </aside>
        </dialog>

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
    @auth
        <x-recapp.onboarding-dialog />
    @endauth

    @stack('scripts')
</body>
</html>
