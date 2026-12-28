@props(['mobile' => false])

@php
    $authUser = auth()->user();
    $mainLinks = [
        ['title' => 'Dashboard', 'to' => route('dashboard'), 'icon' => 'house', 'match' => ['dashboard']],
        ['title' => 'Le mie materie', 'to' => route('materials.subjects'), 'icon' => 'book-open', 'match' => ['subjects', 'subjects/*']],
        ['title' => 'Piani di studio', 'to' => route('study-plans.index'), 'icon' => 'layers-3', 'match' => ['plans', 'plans/*']],
        ['title' => 'Materiali', 'to' => route('materials.index'), 'icon' => 'folder-open', 'match' => ['materials', 'materials/*']],
        ['title' => 'Community', 'to' => route('community.index'), 'icon' => 'messages-square', 'match' => ['community', 'threads/*']],
        ['title' => 'Classifiche', 'to' => route('gamification.leaderboard'), 'icon' => 'trophy', 'match' => ['leaderboard', 'leaderboard/*']],
        ['title' => 'Badge', 'to' => route('gamification.badges'), 'icon' => 'star', 'match' => ['badges']],
    ];
    $accountLinks = [
        ['title' => 'Profilo', 'to' => route('identity.profile'), 'icon' => 'user-round', 'match' => ['profile']],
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
        <button
            type="button"
            aria-label="Chiudi menu"
            class="ml-auto inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-brand-soft hover:text-brand lg:hidden"
            x-on:click="$store.recapp.mobileOpen = false"
        >
            <x-ui.icon name="x" :size="20" />
        </button>
    @endif
</div>

<nav
    aria-label="Menu studente"
    class="flex-1 overflow-y-auto px-4 pt-6 lg:compact:px-2"
>
    @foreach (['Studio' => $mainLinks, 'Account' => $accountLinks] as $groupLabel => $links)
        <div class="mb-6">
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
                        @if ($isActive) aria-current="page" @endif
                        class="flex min-h-11 items-center gap-3 rounded-[10px] px-3 font-semibold transition-colors lg:compact:justify-center lg:compact:px-0 {{ $isActive ? 'bg-brand-soft !font-bold text-brand' : 'text-muted hover:bg-surface hover:text-ink' }}"
                    >
                        <x-ui.icon :name="$link['icon']" :size="19" :stroke-width="1.8" />
                        <span class="lg:compact:hidden">{{ $link['title'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

<div class="mt-auto px-4 pb-4 lg:compact:px-2">
    <button
        type="button"
        x-on:click="$store.recapp.mobileOpen = false; $store.recapp.helpOpen = true"
        title="Guida RecApp"
        class="mb-3 flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-left font-semibold text-muted transition-colors hover:bg-surface hover:text-ink lg:compact:justify-center lg:compact:px-0"
    >
        <x-ui.icon name="circle-help" :size="19" />
        <span class="lg:compact:hidden">Guida RecApp</span>
    </button>

    <div class="flex items-center gap-2 border-t border-line pt-4 lg:compact:flex-col lg:compact:justify-center">
        <a
            href="{{ route('identity.profile') }}"
            x-on:click="$store.recapp.mobileOpen = false"
            aria-label="Apri profilo"
            class="flex min-h-11 min-w-0 flex-1 items-center gap-2.5"
        >
            <x-ui.avatar :name="$authUser?->name" size="size-9" />
            <span class="min-w-0 lg:compact:hidden">
                <strong class="block truncate">{{ $authUser?->name ?? 'Ospite RecApp' }}</strong>
                @if ($authUser !== null)
                    <span class="block truncate text-muted">{{ '@' . $authUser->username }}</span>
                    <span class="block truncate text-muted">{{ $authUser->isAdmin() ? 'Amministratore' : 'Studente' }}</span>
                @endif
            </span>
        </a>
        @auth
            <form method="POST" action="{{ route('identity.logout') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    title="Esci"
                    aria-label="Esci"
                    class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted transition-colors hover:bg-brand-soft hover:text-brand"
                >
                    <x-ui.icon name="log-out" :size="17" />
                </button>
            </form>
        @endauth
    </div>
</div>
