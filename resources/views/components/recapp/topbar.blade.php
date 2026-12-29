@php
    $breadcrumb = match (true) {
        request()->routeIs('dashboard') => ['title' => 'Dashboard', 'url' => route('dashboard')],
        request()->routeIs('materials.subjects', 'materials.subject') => ['title' => 'Le mie materie', 'url' => route('materials.subjects')],
        request()->routeIs('materials.index', 'materials.reviews.*') => ['title' => 'Materiali', 'url' => route('materials.index')],
        request()->routeIs('study-plans.*') => ['title' => 'Piani di studio', 'url' => route('study-plans.index')],
        request()->routeIs('community.*') => ['title' => 'Community', 'url' => route('community.index')],
        request()->routeIs('gamification.leaderboard*') => ['title' => 'Classifiche', 'url' => route('gamification.leaderboard')],
        request()->routeIs('gamification.badges') => ['title' => 'Badge', 'url' => route('gamification.badges')],
        request()->routeIs('identity.profile') => ['title' => 'Profilo', 'url' => route('identity.profile')],
        request()->routeIs('identity.settings') => ['title' => 'Impostazioni', 'url' => route('identity.settings')],
        request()->routeIs('admin.*') => ['title' => 'Pannello Admin', 'url' => route('admin.dashboard')],
        // Error pages: the section is already escaped.
        default => ['title' => new \Illuminate\Support\HtmlString($__env->yieldContent('title', 'RecApp')), 'url' => url()->current()],
    };

    $detailLabel = match (true) {
        request()->routeIs('materials.subject') => data_get(request()->route('course'), 'name'),
        request()->routeIs('materials.reviews.*', 'study-plans.reviews.*') => 'Recensioni',
        request()->routeIs('study-plans.create') => 'Nuovo piano di studio',
        request()->routeIs('study-plans.show') => 'Lettore del piano',
        request()->routeIs('study-plans.questions.edit') => 'Correggi la domanda',
        request()->routeIs('community.create') => 'Nuova discussione',
        request()->routeIs('community.show') => 'Discussione',
        request()->routeIs('gamification.leaderboard.study-plan') => 'Classifica piano',
        default => null,
    };
@endphp

<header class="sticky top-0 z-20 flex h-[74px] items-center justify-between gap-2 border-b border-line bg-panel px-3 sm:px-7 lg:px-8">
    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
        <x-ui.button type="button" variant="icon" aria-label="Apri menu" data-tour="menu" class="lg:hidden" x-on:click="$store.recapp.mobileOpen = true">
            <x-ui.icon name="menu" :size="20" />
        </x-ui.button>

        <x-ui.button
            type="button"
            variant="icon"
            class="max-lg:hidden"
            ::aria-label="$store.recapp.compact ? 'Espandi barra laterale' : 'Comprimi barra laterale'"
            x-on:click="$store.recapp.toggleCompact()"
        >
            <span class="recapp-swap" data-swap="compact">
                <x-ui.icon name="panel-left-close" :size="19" />
                <x-ui.icon name="panel-left-open" :size="19" />
            </span>
        </x-ui.button>

        <nav aria-label="Percorso" class="min-w-0">
            <ol class="flex min-w-0 items-center gap-2">
                <li class="hidden shrink-0 items-center gap-2 text-muted {{ $detailLabel === null ? 'sm:flex' : 'xl:flex' }}">
                    <span>Area studio</span>
                    <x-ui.icon name="chevron-right" :size="15" class="shrink-0 text-muted" />
                </li>
                <li class="min-w-0">
                    <a
                        href="{{ $breadcrumb['url'] }}"
                        @if ($detailLabel === null) aria-current="page" @endif
                        class="flex min-h-11 min-w-0 items-center rounded-lg font-bold hover:text-brand"
                    >
                        <span class="truncate">{{ $breadcrumb['title'] }}</span>
                    </a>
                </li>
                @if ($detailLabel !== null)
                    <li class="hidden min-w-0 items-center gap-2 md:flex">
                        <x-ui.icon name="chevron-right" :size="15" class="shrink-0 text-muted" />
                        <span title="{{ $detailLabel }}" aria-current="page" class="max-w-52 truncate text-muted">{{ $detailLabel }}</span>
                    </li>
                @endif
            </ol>
        </nav>
    </div>

    <div class="flex shrink-0 items-center gap-1 sm:gap-2.5">
        <x-recapp.theme-toggle />

        @auth
            <x-ui.button variant="icon" :href="route('materials.index')" aria-label="Cerca materiali didattici" class="sm:hidden">
                <x-ui.icon name="search" :size="18" />
            </x-ui.button>
            <form method="GET" action="{{ route('materials.index') }}" role="search" data-verbatim class="relative w-52 max-sm:hidden xl:w-64">
                <x-ui.icon name="search" :size="17" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted" />
                <x-ui.input
                    type="search"
                    name="q"
                    aria-label="Cerca materiali didattici"
                    placeholder="Cerca materiali…"
                    value="{{ request()->routeIs('materials.index') && is_string(request('q')) ? request('q') : '' }}"
                    class="!border-line !bg-surface !pl-10 hover:!border-input-border focus:!border-brand"
                />
            </form>

            <a href="{{ route('identity.profile') }}" data-tour="nav-profile" class="group grid size-11 place-items-center rounded-full transition-[scale] duration-160 ease-out motion-safe:active:scale-[0.96]">
                <x-ui.avatar :name="auth()->user()?->name" aria-hidden="true" class="transition-shadow group-hover:ring-4 group-hover:ring-brand/15" />
                <span class="sr-only">Profilo studente</span>
            </a>
        @endauth
    </div>
</header>
