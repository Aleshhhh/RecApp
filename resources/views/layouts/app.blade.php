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
<body
    class="min-h-dvh bg-surface font-sans text-sm text-ink antialiased"
    x-data
    x-init="
        if (!@js(auth()->check()) && !$store.recapp.me && !@js(request()->is('login', 'register', 'reset-password'))) {
            window.location.replace('{{ route('identity.login') }}');
        }
    "
>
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

            <main class="mx-auto w-full max-w-[1530px] flex-1 px-4 py-6 sm:px-7 lg:px-8 lg:py-7">
                @include('layouts.partials.flash')

                @yield('content')
            </main>

            <footer class="border-t border-line bg-white py-3 text-center text-xs text-muted">
                &copy; {{ date('Y') }} {{ config('app.name', 'RecApp') }} — Piattaforma di apprendimento attivo &middot; Politecnico di Bari
            </footer>
        </div>
    </div>

    <x-recapp.global-modals />
    <x-recapp.onboarding-dialog />

    <div
        x-show="$store.recapp.storageError"
        x-cloak
        role="alert"
        class="fixed bottom-4 left-4 z-50 max-w-sm rounded-xl bg-red-900 p-4 text-white shadow-lg"
    >
        Spazio locale esaurito o non disponibile. Le ultime modifiche potrebbero andare perse al ricaricamento.
    </div>

    <div
        role="status"
        :class="$store.recapp.message ? 'fixed bottom-5 right-5 z-50 max-w-[calc(100%-2.5rem)] rounded-xl bg-ink px-5 py-4 text-white shadow-lg' : 'sr-only'"
        x-text="$store.recapp.message"
    ></div>

    @stack('scripts')
</body>
</html>
