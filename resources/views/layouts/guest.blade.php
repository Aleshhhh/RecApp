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
<body class="min-h-screen bg-surface font-sans text-sm text-ink antialiased flex flex-col">
    <main class="flex-1 flex flex-col justify-center items-center px-4 py-10">
        <div class="w-full max-w-2xl">
            @include('layouts.partials.flash')

            @yield('content')
        </div>
    </main>

    @include('layouts.partials.footer')

    @stack('scripts')
</body>
</html>
