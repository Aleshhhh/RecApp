<header class="bg-white border-b border-slate-200">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between" aria-label="Navigazione principale">
        <a href="{{ route('home') }}" class="text-lg font-bold tracking-tight text-slate-900">
            {{ config('app.name', 'RecApp') }}
        </a>

        <div class="flex items-center gap-4 text-sm font-medium text-slate-700">
            @yield('nav-links')

            @auth
                <span class="text-slate-600">{{ auth()->user()->name }}</span>
            @endauth
        </div>
    </nav>
</header>
