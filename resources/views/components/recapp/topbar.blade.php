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

<header class="sticky top-0 z-20 flex h-[74px] items-center justify-between gap-2 border-b border-line bg-white px-3 sm:px-7 lg:px-8">
    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
        <button
            type="button"
            aria-label="Apri menu"
            class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-[#eeeff8] hover:text-brand lg:hidden"
            x-on:click="$store.recapp.mobileOpen = true"
        >
            <x-ui.icon name="menu" :size="20" />
        </button>

        <button
            type="button"
            class="hidden min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-[#eeeff8] hover:text-brand lg:inline-grid"
            :aria-label="$store.recapp.compact ? 'Espandi barra laterale' : 'Comprimi barra laterale'"
            x-on:click="$store.recapp.toggleCompact()"
        >
            <span x-show="$store.recapp.compact" x-cloak><x-ui.icon name="panel-left-open" :size="19" /></span>
            <span x-show="!$store.recapp.compact"><x-ui.icon name="panel-left-close" :size="19" /></span>
        </button>

        <span class="hidden text-muted sm:inline">Workspace</span>
        <x-ui.icon name="chevron-right" :size="15" class="hidden shrink-0 text-muted sm:block" />
        <a href="{{ $breadcrumb['url'] }}" class="flex min-h-11 min-w-0 items-center rounded-lg font-bold hover:text-brand">
            <span class="truncate">{{ $breadcrumb['title'] }}</span>
        </a>
        @if ($detailLabel !== null)
            <x-ui.icon name="chevron-right" :size="15" class="hidden shrink-0 text-muted md:block" />
            <span title="{{ $detailLabel }}" class="hidden max-w-52 truncate text-muted md:block">{{ $detailLabel }}</span>
        @endif
    </div>

    <div class="flex shrink-0 items-center gap-1 sm:gap-3">
        @auth
            <a
                href="{{ route('materials.index') }}"
                aria-label="Cerca materiali didattici"
                class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-[#eeeff8] hover:text-brand sm:flex sm:min-w-52 sm:justify-start sm:gap-2.5 sm:border sm:border-line sm:bg-surface sm:px-3 xl:min-w-60"
            >
                <x-ui.icon name="search" :size="18" />
                <span class="hidden sm:inline">Cerca materiali…</span>
            </a>

            <a href="{{ route('identity.profile') }}" aria-label="Profilo studente" class="grid size-11 place-items-center rounded-full">
                <x-ui.avatar :name="auth()->user()?->name" />
            </a>
        @endauth
    </div>
</header>
