@php
    $breadcrumb = match (true) {
        request()->routeIs('dashboard') => ['title' => 'Dashboard', 'url' => route('dashboard')],
        request()->routeIs('materials.subjects', 'materials.subject') => ['title' => 'Le mie materie', 'url' => route('materials.subjects')],
        request()->routeIs('materials.index') => ['title' => 'Materiali', 'url' => route('materials.index')],
        request()->routeIs('study-plans.*') => ['title' => 'Piani di studio', 'url' => route('materials.subjects')],
        request()->routeIs('community.*') => ['title' => 'Community', 'url' => route('community.index')],
        request()->routeIs('gamification.leaderboard*') => ['title' => 'Classifiche', 'url' => route('gamification.leaderboard')],
        request()->routeIs('gamification.badges') => ['title' => 'Badge', 'url' => route('gamification.badges')],
        request()->routeIs('identity.profile') => ['title' => 'Profilo', 'url' => route('identity.profile')],
        request()->routeIs('identity.settings') => ['title' => 'Impostazioni', 'url' => route('identity.settings')],
        request()->routeIs('admin.*') => ['title' => 'Pannello Admin', 'url' => route('admin.dashboard')],
        default => ['title' => 'Dashboard', 'url' => route('dashboard')],
    };

    $detailLabel = match (true) {
        request()->routeIs('study-plans.create') => 'Nuovo piano di studio',
        request()->routeIs('study-plans.show') => 'Lettore del piano',
        request()->routeIs('community.create') => 'Nuova discussione',
        request()->routeIs('community.show') => 'Discussione',
        request()->routeIs('gamification.leaderboard.study-plan') => 'Classifica piano',
        default => null,
    };
@endphp

<header class="sticky top-0 z-20 flex h-[52px] items-center justify-between gap-2 border-b border-line bg-panel px-4 sm:px-6 lg:px-8">
    <div class="flex min-w-0 items-center gap-2">
        <button
            type="button"
            aria-label="Apri menu"
            class="inline-grid size-9 place-items-center rounded-md text-muted transition-colors duration-120 hover:bg-surface-subtle hover:text-ink lg:hidden"
            x-on:click="$store.recapp.mobileOpen = true"
        >
            <x-ui.icon name="menu" :size="18" />
        </button>

        <button
            type="button"
            class="hidden size-8 place-items-center rounded-md text-muted transition-colors duration-120 hover:bg-surface-subtle hover:text-ink lg:inline-grid"
            :aria-label="$store.recapp.compact ? 'Espandi barra laterale' : 'Comprimi barra laterale'"
            x-on:click="$store.recapp.toggleCompact()"
        >
            <span x-show="$store.recapp.compact" x-cloak><x-ui.icon name="panel-left-open" :size="16" /></span>
            <span x-show="!$store.recapp.compact"><x-ui.icon name="panel-left-close" :size="16" /></span>
        </button>

        <nav aria-label="Percorso" class="min-w-0">
            <ol class="flex min-w-0 items-center gap-1.5 text-[13px]">
                <li class="hidden items-center gap-1.5 text-muted sm:flex">
                    <span>Politecnico di Bari</span>
                    <span class="text-line-strong" aria-hidden="true">/</span>
                </li>
                <li class="min-w-0">
                    <a
                        href="{{ $breadcrumb['url'] }}"
                        @if ($detailLabel === null) aria-current="page" @endif
                        class="flex min-h-8 min-w-0 items-center rounded-md font-medium text-ink hover:text-accent"
                    >
                        <span class="truncate">{{ $breadcrumb['title'] }}</span>
                    </a>
                </li>
                @if ($detailLabel !== null)
                    <li class="hidden min-w-0 items-center gap-1.5 md:flex">
                        <span class="text-line-strong" aria-hidden="true">/</span>
                        <span title="{{ $detailLabel }}" aria-current="page" class="max-w-52 truncate text-muted">{{ $detailLabel }}</span>
                    </li>
                @endif
            </ol>
        </nav>
    </div>

    <div class="flex shrink-0 items-center gap-1.5">
        @auth
            <a
                href="{{ route('materials.index') }}"
                aria-label="Cerca materiali didattici"
                class="inline-grid size-9 place-items-center rounded-md text-muted transition-colors duration-120 hover:bg-surface-subtle hover:text-ink sm:flex sm:h-8 sm:w-52 sm:justify-start sm:gap-2 sm:border sm:border-line sm:bg-surface sm:px-2.5"
            >
                <x-ui.icon name="search" :size="14" />
                <span class="hidden text-xs sm:inline">Cerca materiali…</span>
            </a>
        @endauth

        <button
            type="button"
            class="inline-grid size-9 sm:size-8 place-items-center rounded-md text-muted transition-colors duration-120 hover:bg-surface-subtle hover:text-ink"
            :aria-label="$store.recapp.darkMode ? 'Attiva tema chiaro' : 'Attiva tema scuro di studio'"
            :aria-pressed="$store.recapp.darkMode.toString()"
            :title="$store.recapp.darkMode ? 'Tema chiaro' : 'Tema scuro di studio'"
            x-on:click="$store.recapp.toggleDarkMode()"
        >
            <span x-show="$store.recapp.darkMode" x-cloak><x-ui.icon name="sun" :size="16" /></span>
            <span x-show="!$store.recapp.darkMode"><x-ui.icon name="moon" :size="16" /></span>
        </button>

        @auth
            <a href="{{ route('identity.profile') }}" aria-label="Profilo studente" class="grid size-9 sm:size-8 place-items-center rounded-full">
                <x-ui.avatar :name="auth()->user()?->name" size="size-7" />
            </a>
        @endauth
    </div>
</header>
