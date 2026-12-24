<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Benvenuto') — {{ config('app.name', 'RecApp') }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])
    @endif

    @stack('styles')
</head>
<body class="recapp-vellum-grid flex min-h-dvh flex-col font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:font-semibold focus:text-brand-contrast focus:shadow-lg">
        Salta al contenuto principale
    </a>

    @hasSection('full_bleed')
        @yield('header')
        <main id="main-content" class="recapp-enter flex-1">
            @include('layouts.partials.flash')
            @yield('content')
        </main>
    @else
        <main id="main-content" class="recapp-enter flex flex-1 flex-col justify-center px-4 py-8 sm:px-6 sm:py-12">
            <div class="mx-auto w-full @yield('container_width', 'max-w-6xl')">
                @include('layouts.partials.flash')
                @yield('content')
            </div>
        </main>
    @endif

    @include('layouts.partials.footer')

    @stack('scripts')
</body>
</html>
