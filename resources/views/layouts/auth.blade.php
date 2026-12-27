<!DOCTYPE html>
<html lang="it"@if (request()->cookie('recapp_theme') === 'dark') data-theme="dark"@endif>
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

    <main id="main-content" class="min-h-dvh p-4 sm:p-7">
        <div class="mx-auto grid max-w-[1100px] overflow-hidden rounded-2xl border border-line bg-panel lg:min-h-[calc(100dvh-56px)] lg:grid-cols-[1fr_1.1fr]">
            <div class="relative flex flex-col justify-between gap-8 overflow-hidden bg-brand-soft p-5 sm:p-8 lg:p-10">
                <a href="{{ route('home') }}" class="z-10 flex min-h-11 items-center self-start">
                    <x-ui.brand />
                </a>
                <div class="relative z-10 hidden lg:block">
                    <p class="font-display text-4xl leading-[1.12] font-extrabold tracking-[-0.03em] text-balance text-ink xl:text-5xl">
                        Studiare insieme, un passo alla volta.
                    </p>
                    <p class="mt-4 max-w-80 text-pretty text-muted">
                        Dispense, quiz e percorsi di studio sequenziali per preparare gli esami durante il semestre.
                    </p>
                </div>
                <div class="relative z-10 hidden text-xs font-semibold text-muted lg:block">
                    Politecnico di Bari &middot; Accesso istituzionale
                </div>
                <svg aria-hidden="true" viewBox="0 0 300 300" class="pointer-events-none absolute -right-20 -bottom-24 hidden w-96 text-brand/20 opacity-70 lg:block">
                    <circle cx="150" cy="150" r="125" fill="none" stroke="currentColor" stroke-width="1" />
                    <circle cx="150" cy="150" r="100" fill="none" stroke="currentColor" stroke-width="1" />
                    <circle cx="150" cy="150" r="75" fill="none" stroke="currentColor" stroke-width="1" />
                    <circle cx="150" cy="150" r="50" fill="currentColor" />
                </svg>
            </div>
            <div class="grid content-center p-5 sm:p-10 lg:p-12">
                @include('layouts.partials.flash')
                <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em] text-balance">@yield('auth_title')</h1>
                <p class="mt-2 mb-6 text-pretty text-muted">@yield('auth_description')</p>
                @yield('content')
            </div>
        </div>
    </main>

    @stack('scripts')
</body>
</html>
