@props(['mobile' => false])

@php
    $authUser = auth()->user();
    $mainLinks = [
        ['title' => 'Dashboard', 'to' => route('dashboard'), 'icon' => 'house', 'match' => ['dashboard']],
        ['title' => 'Le mie materie', 'to' => route('materials.subjects'), 'icon' => 'book-open', 'match' => ['subjects', 'subjects/*'], 'tour' => 'nav-subjects'],
        ['title' => 'Piani di studio', 'to' => route('study-plans.index'), 'icon' => 'layers-3', 'match' => ['plans', 'plans/*']],
        ['title' => 'Materiali', 'to' => route('materials.index'), 'icon' => 'folder-open', 'match' => ['materials', 'materials/*'], 'tour' => 'nav-materials'],
        ['title' => 'Community', 'to' => route('community.index'), 'icon' => 'messages-square', 'match' => ['community', 'threads/*'], 'tour' => 'nav-community'],
        ['title' => 'Classifiche', 'to' => route('gamification.leaderboard'), 'icon' => 'trophy', 'match' => ['leaderboard', 'leaderboard/*'], 'tour' => 'nav-leaderboard'],
        ['title' => 'Badge', 'to' => route('gamification.badges'), 'icon' => 'star', 'match' => ['badges']],
    ];
    $accountLinks = [
        ['title' => 'Profilo', 'to' => route('identity.profile'), 'icon' => 'user-round', 'match' => ['profile'], 'tour' => 'nav-profile'],
        ['title' => 'Impostazioni', 'to' => route('identity.settings'), 'icon' => 'settings-2', 'match' => ['settings']],
    ];
    if ($authUser !== null && $authUser->isAdmin()) {
        $accountLinks[] = ['title' => 'Pannello Admin', 'to' => route('admin.dashboard'), 'icon' => 'clipboard-list', 'match' => ['admin', 'admin/*']];
    }
@endphp

<div
    class="flex h-[74px] shrink-0 items-center border-b border-line px-5 lg:compact:justify-center lg:compact:px-1"
>
    <a
        href="{{ route('dashboard') }}"
        x-on:click="$store.recapp.mobileOpen = false"
        aria-label="RecApp dashboard"
        class="flex min-h-11 items-center lg:compact:[&_span>span:last-child]:hidden"
    >
        <x-ui.brand />
    </a>
    @if ($mobile)
        <x-ui.button type="button" variant="icon" aria-label="Chiudi menu" class="-mr-2 ml-auto lg:hidden" x-on:click="$store.recapp.mobileOpen = false">
            <x-ui.icon name="x" :size="20" />
        </x-ui.button>
    @endif
</div>

<nav
    aria-label="Menu studente"
    class="flex-1 overflow-y-auto px-4 pt-6 low:pt-2 lg:compact:px-2"
>
    @foreach (['Studio' => $mainLinks, 'Account' => $accountLinks] as $groupLabel => $links)
        <div class="mb-6 low:mb-2">
            <div class="mb-1.5 px-3 text-xs font-semibold text-muted lg:compact:sr-only">
                {{ $groupLabel }}
            </div>
            <div class="grid gap-1">
                @foreach ($links as $link)
                    @php
                        $isActive = request()->is(...$link['match']);
                    @endphp
                    <a
                        href="{{ $link['to'] }}"
                        x-on:click="$store.recapp.mobileOpen = false"
                        title="{{ $link['title'] }}"
                        aria-label="{{ $link['title'] }}"
                        @isset($link['tour']) data-tour="{{ $link['tour'] }}" @endisset
                        @if ($isActive) aria-current="page" @endif
                        class="recapp-row flex min-h-11 items-center gap-3 rounded-xl px-3 font-semibold low:min-h-9 lg:compact:justify-center lg:compact:px-0 {{ $isActive ? 'bg-brand-soft !font-bold text-brand' : 'text-muted hover:text-ink' }}"
                    >
                        <x-ui.icon :name="$link['icon']" :size="19" :stroke-width="1.8" />
                        <span class="lg:compact:hidden">{{ $link['title'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

<div class="mt-auto px-4 pb-4 low:pb-3 lg:compact:px-2">
    <button
        type="button"
        x-on:click="$store.recapp.mobileOpen = false; $store.recapp.helpOpen = true"
        title="Guida RecApp"
        data-tour="help"
        class="recapp-row mb-3 flex min-h-11 w-full low:mb-1 low:min-h-9 items-center gap-3 rounded-xl px-3 text-left font-semibold text-muted hover:text-ink lg:compact:justify-center lg:compact:px-0"
    >
        <x-ui.icon name="circle-help" :size="19" />
        <span class="lg:compact:hidden">Guida RecApp</span>
    </button>

    <div class="flex items-center gap-2 border-t border-line pt-4 low:pt-3 lg:compact:flex-col lg:compact:justify-center">
        <a
            href="{{ route('identity.profile') }}"
            x-on:click="$store.recapp.mobileOpen = false"
            title="Apri profilo"
            class="group flex min-h-11 min-w-0 flex-1 items-center gap-2.5"
        >
            <x-ui.avatar :name="$authUser?->name" size="size-9" aria-hidden="true" />
            <span class="min-w-0 lg:compact:hidden">
                <strong class="block truncate group-hover:text-brand">{{ $authUser?->name ?? 'Ospite RecApp' }}</strong>
                @if ($authUser !== null)
                    <span class="block truncate text-muted">{{ '@' . $authUser->username }}</span>
                    <span class="block truncate text-muted low:hidden">{{ $authUser->isAdmin() ? 'Amministratore' : 'Studente' }}</span>
                @endif
            </span>
        </a>
        @auth
            <form method="POST" action="{{ route('identity.logout') }}" class="shrink-0">
                @csrf
                <x-ui.button variant="icon" title="Esci" aria-label="Esci">
                    <x-ui.icon name="log-out" :size="17" />
                </x-ui.button>
            </form>
        @endauth
    </div>
</div>
