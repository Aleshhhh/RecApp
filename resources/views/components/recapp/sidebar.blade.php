@props(['mobile' => false])

@php
    $authUser = auth()->user();
    $mainLinks = [
        ['title' => 'Dashboard', 'to' => route('dashboard'), 'icon' => 'house', 'match' => ['dashboard']],
        ['title' => 'Le mie materie', 'to' => route('materials.subjects'), 'icon' => 'book-open', 'match' => ['subjects', 'subjects/*', 'plans/*']],
        ['title' => 'I miei materiali', 'to' => route('materials.index'), 'icon' => 'folder-open', 'match' => ['materials']],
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
    class="flex h-[60px] shrink-0 items-center border-b border-rail-line px-4"
    :class="$store.recapp.compact && !@js($mobile) ? 'lg:justify-center lg:px-1' : ''"
>
    <a
        href="{{ route('dashboard') }}"
        x-on:click="$store.recapp.mobileOpen = false"
        aria-label="RECAPP dashboard"
        class="flex min-h-11 items-center rounded-md focus-visible:outline-rail-accent"
        :class="$store.recapp.compact && !@js($mobile) ? 'lg:[&_span>span:last-child]:hidden' : ''"
    >
        <x-ui.brand tone="rail" />
    </a>
    @if ($mobile)
        <button
            type="button"
            aria-label="Chiudi menu"
            class="ml-auto inline-grid min-h-11 min-w-11 place-items-center rounded-md text-rail-muted transition-colors duration-150 hover:bg-rail-hover hover:text-rail-ink focus-visible:outline-rail-accent lg:hidden"
            x-on:click="$store.recapp.mobileOpen = false"
        >
            <x-ui.icon name="x" :size="20" />
        </button>
    @endif
</div>

<nav
    aria-label="Menu studente"
    class="flex-1 overflow-y-auto px-3 pt-5"
    :class="$store.recapp.compact && !@js($mobile) ? 'lg:px-2' : ''"
>
    @foreach (['Workspace' => $mainLinks, 'Account' => $accountLinks] as $groupLabel => $links)
        <div class="mb-6">
            <div
                class="mb-2 px-3 text-[11px] font-semibold tracking-[0.1em] text-rail-muted uppercase"
                :class="$store.recapp.compact && !@js($mobile) ? 'lg:sr-only' : ''"
            >
                {{ $groupLabel }}
            </div>
            <div class="grid gap-0.5">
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
                        class="flex min-h-11 items-center gap-3 rounded-md px-3 text-sm transition-colors duration-150 focus-visible:outline-rail-accent {{ $isActive ? 'bg-rail-active font-semibold text-rail-ink' : 'font-medium text-rail-muted hover:bg-rail-hover hover:text-rail-ink' }}"
                        :class="$store.recapp.compact && !@js($mobile) ? 'lg:justify-center lg:px-0' : ''"
                    >
                        <x-ui.icon :name="$link['icon']" :size="18" :stroke-width="1.75" :class="$isActive ? 'text-rail-accent shrink-0' : 'shrink-0'" />
                        <span :class="$store.recapp.compact && !@js($mobile) ? 'lg:hidden' : ''">{{ $link['title'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

<div class="mt-auto px-3 pb-3" :class="$store.recapp.compact && !@js($mobile) ? 'lg:px-2' : ''">
    <button
        type="button"
        x-on:click="$store.recapp.mobileOpen = false; $store.recapp.helpOpen = true"
        title="Guida RECAPP"
        class="mb-2 flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-left text-sm font-medium text-rail-muted transition-colors duration-150 hover:bg-rail-hover hover:text-rail-ink focus-visible:outline-rail-accent"
        :class="$store.recapp.compact && !@js($mobile) ? 'lg:justify-center lg:px-0' : ''"
    >
        <x-ui.icon name="circle-help" :size="18" class="shrink-0" />
        <span :class="$store.recapp.compact && !@js($mobile) ? 'lg:hidden' : ''">Guida RECAPP</span>
    </button>

    <div
        class="flex items-center gap-2 border-t border-rail-line pt-3"
        :class="$store.recapp.compact && !@js($mobile) ? 'lg:flex-col lg:justify-center' : ''"
    >
        <a
            href="{{ route('identity.profile') }}"
            x-on:click="$store.recapp.mobileOpen = false"
            aria-label="Apri profilo"
            class="flex min-h-11 min-w-0 flex-1 items-center gap-2.5 rounded-md focus-visible:outline-rail-accent"
        >
            <x-ui.avatar :name="$authUser?->name" size="size-9" tone="rail" />
            <span class="min-w-0" :class="$store.recapp.compact && !@js($mobile) ? 'lg:hidden' : ''">
                <strong class="block truncate text-sm font-semibold text-rail-ink">{{ $authUser?->name ?? 'Ospite RecApp' }}</strong>
                @if ($authUser !== null)
                    <span class="block truncate font-mono text-[11px] text-rail-muted">{{ '@' . $authUser->username }}</span>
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
                    class="inline-grid min-h-11 min-w-11 place-items-center rounded-md text-rail-muted transition-colors duration-150 hover:bg-rail-hover hover:text-rail-ink focus-visible:outline-rail-accent"
                >
                    <x-ui.icon name="log-out" :size="17" />
                </button>
            </form>
        @endauth
    </div>
</div>
