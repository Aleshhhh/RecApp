@props([
    'title' => 'RecApp',
    'description' => '',
])
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $title) — {{ config('app.name', 'RecApp') }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])
    @endif

    @stack('styles')
</head>
<body class="min-h-dvh bg-surface font-sans text-sm text-ink antialiased" x-data>
    <main class="min-h-dvh p-4 sm:p-7">
        <div class="mx-auto grid max-w-[1100px] overflow-hidden rounded-2xl border border-line bg-white lg:min-h-[calc(100dvh-56px)] lg:grid-cols-[1fr_1.1fr]">
            <div class="relative flex flex-col justify-between gap-8 overflow-hidden bg-[#eeecff] p-5 sm:p-8 lg:p-10">
                <a href="{{ route('home') }}" class="z-10 flex min-h-11 items-center self-start">
                    <x-ui.brand />
                </a>
                <div class="relative z-10 hidden lg:block">
                    <x-ui.pill>
                        <x-ui.icon name="graduation-cap" :size="15" />
                        Workspace universitario
                    </x-ui.pill>
                    <h2 class="mt-4 font-display text-5xl leading-tight font-extrabold tracking-[-.06em]">
                        Studiare insieme, un passo alla volta.
                    </h2>
                    <p class="mt-4 max-w-80 text-muted">
                        Dispense, quiz e percorsi di studio per orientarti durante il semestre.
                    </p>
                </div>
                <div class="relative z-10 hidden text-muted lg:block">Demo locale · Politecnico di Bari</div>
                <svg aria-hidden="true" viewBox="0 0 300 300" class="pointer-events-none absolute -right-20 -bottom-24 hidden w-96 text-[#d9d1ff] lg:block">
                    <circle cx="150" cy="150" r="125" fill="none" stroke="currentColor" stroke-width="1" />
                    <circle cx="150" cy="150" r="100" fill="none" stroke="currentColor" stroke-width="1" />
                    <circle cx="150" cy="150" r="75" fill="none" stroke="currentColor" stroke-width="1" />
                    <circle cx="150" cy="150" r="50" fill="currentColor" />
                </svg>
            </div>
            <div class="grid content-center p-5 sm:p-10 lg:p-12">
                @include('layouts.partials.flash')
                <h1 class="font-display text-3xl font-extrabold tracking-tight">@yield('auth_title')</h1>
                <p class="mt-2 mb-6 text-muted">@yield('auth_description')</p>
                @yield('content')
            </div>
        </div>
    </main>

    <div
        role="status"
        :class="$store.recapp.message ? 'fixed bottom-5 right-5 z-50 max-w-[calc(100%-2.5rem)] rounded-xl bg-ink px-5 py-4 text-white shadow-lg' : 'sr-only'"
        x-text="$store.recapp.message"
    ></div>

    @stack('scripts')
</body>
</html>
