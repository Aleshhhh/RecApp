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
    class="flex h-[52px] shrink-0 items-center border-b border-rail-line px-4"
    :class="$store.recapp.compact && !@js($mobile) ? 'lg:justify-center lg:px-1' : ''"
>
    <a
        href="{{ route('dashboard') }}"
        x-on:click="$store.recapp.mobileOpen = false"
        aria-label="RecApp dashboard"
        class="flex min-h-9 items-center rounded-md"
        :class="$store.recapp.compact && !@js($mobile) ? 'lg:[&_span>span:last-child]:hidden' : ''"
    >
        <x-ui.brand />
    </a>
    @if ($mobile)
        <button
            type="button"
            aria-label="Chiudi menu"
            class="ml-auto inline-grid size-9 place-items-center rounded-md text-rail-muted transition-colors duration-150 hover:bg-rail-hover hover:text-rail-ink lg:hidden"
            x-on:click="$store.recapp.mobileOpen = false"
        >
            <x-ui.icon name="x" :size="18" />
        </button>
    @endif
</div>

<nav
    aria-label="Menu studente"
    class="flex-1 overflow-y-auto px-2.5 py-3"
    :class="$store.recapp.compact && !@js($mobile) ? 'lg:px-2' : ''"
>
    @foreach (['Studio' => $mainLinks, 'Account' => $accountLinks] as $groupLabel => $links)
        <div class="mb-5">
            <div
                class="mb-1 px-2.5 text-[11px] font-medium text-rail-muted/80"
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
                        class="flex min-h-9 items-center gap-2.5 rounded-md px-2.5 text-[13px] transition-colors duration-120 {{ $isActive ? 'bg-rail-active font-semibold text-rail-ink' : 'font-medium text-rail-muted hover:bg-rail-hover hover:text-rail-ink' }}"
                        :class="$store.recapp.compact && !@js($mobile) ? 'lg:justify-center lg:px-0' : ''"
                    >
                        <x-ui.icon :name="$link['icon']" :size="16" :stroke-width="$isActive ? 2 : 1.75" class="shrink-0" />
                        <span :class="$store.recapp.compact && !@js($mobile) ? 'lg:hidden' : ''">{{ $link['title'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

<div class="mt-auto border-t border-rail-line px-2.5 py-2.5" :class="$store.recapp.compact && !@js($mobile) ? 'lg:px-2' : ''">
    <button
        type="button"
        x-on:click="$store.recapp.mobileOpen = false; $store.recapp.helpOpen = true"
        title="Guida rapida"
        class="mb-1.5 flex min-h-9 w-full items-center gap-2.5 rounded-md px-2.5 text-left text-[13px] font-medium text-rail-muted transition-colors duration-120 hover:bg-rail-hover hover:text-rail-ink"
        :class="$store.recapp.compact && !@js($mobile) ? 'lg:justify-center lg:px-0' : ''"
    >
        <x-ui.icon name="circle-help" :size="16" class="shrink-0" />
        <span :class="$store.recapp.compact && !@js($mobile) ? 'lg:hidden' : ''">Guida rapida</span>
    </button>

    <div
        class="flex items-center gap-1.5"
        :class="$store.recapp.compact && !@js($mobile) ? 'lg:flex-col lg:justify-center' : ''"
    >
        <a
            href="{{ route('identity.profile') }}"
            x-on:click="$store.recapp.mobileOpen = false"
            aria-label="Apri profilo"
            class="flex min-h-10 min-w-0 flex-1 items-center gap-2 rounded-md px-1.5 transition-colors hover:bg-rail-hover"
        >
            <x-ui.avatar :name="$authUser?->name" size="size-7" />
            <span class="min-w-0" :class="$store.recapp.compact && !@js($mobile) ? 'lg:hidden' : ''">
                <strong class="block truncate text-xs font-semibold text-rail-ink">{{ $authUser?->name ?? 'Ospite RecApp' }}</strong>
                @if ($authUser !== null)
                    <span class="block truncate text-[11px] text-rail-muted">{{ '@' . $authUser->username }}</span>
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
                    class="inline-grid size-8 place-items-center rounded-md text-rail-muted transition-colors duration-120 hover:bg-rail-hover hover:text-danger"
                >
                    <x-ui.icon name="log-out" :size="15" />
                </button>
            </form>
        @endauth
    </div>
</div>
