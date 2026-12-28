<!DOCTYPE html>
<html lang="it"@if (request()->cookie('recapp_theme') === 'dark') data-theme="dark"@endif>
<head>
    @include('layouts.partials.head', ['defaultTitle' => 'Benvenuto'])
</head>
<body class="flex min-h-dvh flex-col bg-surface font-sans text-sm text-ink antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2 focus:font-bold focus:text-white focus:shadow-lg">
        Salta al contenuto principale
    </a>

    <main id="main-content" class="flex flex-1 flex-col justify-center px-4 py-8 sm:px-6 sm:py-12">
        <div class="mx-auto w-full @yield('container_width', 'max-w-5xl')">
            @include('layouts.partials.flash')

            @yield('content')
        </div>
    </main>

    @include('layouts.partials.footer')

    @stack('scripts')
</body>
</html>
