<header
    class="sticky top-0 z-20 flex h-[74px] items-center justify-between gap-2 border-b border-line bg-white px-3 sm:px-7 lg:px-8"
    x-data="{
        parentTitle: 'Dashboard',
        parentTo: '/dashboard',
        detail: '',
        computeBreadcrumb() {
            const path = window.location.pathname;
            const params = new URLSearchParams(window.location.search);
            const [, area, id, tab] = path.split('/');
            const contentPage = area === 'plans' || area === 'threads';
            const navMap = {
                dashboard: { title: 'Dashboard', to: '/dashboard' },
                subjects: { title: 'Le mie materie', to: '/subjects' },
                materials: { title: 'I miei materiali', to: '/materials' },
                community: { title: 'Community', to: '/community' },
                leaderboard: { title: 'Classifiche', to: '/leaderboard' },
                badges: { title: 'Badge', to: '/badges' },
                profile: { title: 'Profilo', to: '/profile' },
                settings: { title: 'Impostazioni', to: '/settings' },
                admin: { title: 'Pannello Admin', to: '/admin' },
            };
            const store = this.$store.recapp;
            let related = null;
            if (contentPage) {
                const sid = (area === 'plans'
                    ? store.state.plans.find(p => p.id === (id === 'create' ? params.get('edit') : id))?.subject
                    : store.state.threads.find(t => t.id === id)?.subject) || params.get('subject') || '';
                related = store.subjectOf(sid);
            }
            if (related) {
                this.parentTitle = related.name;
                this.parentTo = `/subjects/${related.id}/${area === 'plans' ? 'plans' : 'community'}`;
            } else if (navMap[area]) {
                this.parentTitle = navMap[area].title;
                this.parentTo = navMap[area].to;
            } else {
                this.parentTitle = contentPage ? 'Le mie materie' : 'Dashboard';
                this.parentTo = contentPage ? '/subjects' : '/dashboard';
            }

            let d = '';
            if (id === 'create') {
                d = area === 'threads' ? 'Nuova discussione' : 'Editor del piano';
            } else if (area === 'subjects' && id) {
                d = store.subjectOf(id)?.name || '';
            } else if (area === 'plans' && id) {
                d = store.state.plans.find(p => p.id === id)?.title || '';
            } else if (area === 'threads' && id) {
                d = store.state.threads.find(t => t.id === id)?.title || '';
            }
            const tabLabels = { leaderboard: 'Classifica', plans: 'Piani', materials: 'Materiali', community: 'Community' };
            this.detail = d ? (tab && tabLabels[tab] ? `${d} · ${tabLabels[tab]}` : d) : '';
        }
    }"
    x-init="computeBreadcrumb()"
>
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
        <a :href="parentTo" class="flex min-h-11 min-w-0 items-center rounded-lg font-bold hover:text-brand">
            <span class="truncate" x-text="parentTitle"></span>
        </a>
        <template x-if="detail">
            <span class="contents">
                <x-ui.icon name="chevron-right" :size="15" class="hidden shrink-0 text-muted md:block" />
                <span :title="detail" class="hidden max-w-52 truncate text-muted md:block" x-text="detail"></span>
            </span>
        </template>
    </div>

    <div class="flex shrink-0 items-center gap-1 sm:gap-3">
        <button
            type="button"
            aria-label="Cerca globalmente"
            x-on:click="$store.recapp.globalQuery = ''; $store.recapp.searchOpen = true"
            class="inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-[#eeeff8] hover:text-brand sm:flex sm:min-w-52 sm:justify-start sm:gap-2.5 sm:border sm:border-line sm:bg-surface sm:px-3 xl:min-w-60"
        >
            <x-ui.icon name="search" :size="18" />
            <span class="hidden sm:inline">Cerca in RECAPP…</span>
            <kbd class="ml-auto hidden rounded border border-line bg-white px-1 text-xs font-semibold xl:inline">⌘ K</kbd>
        </button>

        <button
            type="button"
            :aria-label="`Notifiche, ${$store.recapp.unreadNoticesCount} non lette`"
            x-on:click="$store.recapp.notesOpen = true"
            class="relative inline-grid min-h-11 min-w-11 place-items-center rounded-xl text-muted hover:bg-[#eeeff8] hover:text-brand sm:border sm:border-line"
        >
            <x-ui.icon name="bell" :size="19" />
            <span
                x-show="$store.recapp.unreadNoticesCount > 0"
                x-cloak
                class="absolute top-2 right-2 size-2.5 rounded-full border-2 border-white bg-[#6655e5]"
            ></span>
        </button>

        <a href="{{ route('identity.profile') }}" aria-label="Profilo studente" class="grid size-11 place-items-center rounded-full">
            <x-ui.avatar :name="auth()->user()?->name" />
        </a>
    </div>
</header>
