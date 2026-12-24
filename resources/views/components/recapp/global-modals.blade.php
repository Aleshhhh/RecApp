<x-ui.modal title="Ricerca globale" open-expr="$store.recapp.searchOpen" close-expr="$store.recapp.searchOpen = false">
    <x-ui.input
        type="search"
        aria-label="Cerca in RECAPP"
        placeholder="Cerca una materia o un tuo PDF…"
        x-model="$store.recapp.globalQuery"
        x-effect="if ($store.recapp.searchOpen) { $nextTick(() => $el.focus()); }"
    />
    <div class="mt-3 grid gap-1">
        <template x-for="r in $store.recapp.globalSearchResults" :key="r.to">
            <a
                class="flex min-h-11 items-center justify-between gap-3 rounded-lg px-3 hover:bg-surface"
                :href="r.to"
                x-on:click="$store.recapp.searchOpen = false"
            >
                <strong x-text="r.title"></strong>
                <span class="text-muted" x-text="r.type"></span>
            </a>
        </template>
        <template x-if="$store.recapp.globalSearchResults.length === 0">
            <p class="p-3 text-muted" x-text="$store.recapp.globalQuery.trim() ? 'Nessun risultato.' : 'Inizia a digitare per cercare.'"></p>
        </template>
    </div>
</x-ui.modal>

<x-ui.modal title="Notifiche" open-expr="$store.recapp.notesOpen" close-expr="$store.recapp.notesOpen = false">
    <div class="mb-2 flex justify-end">
        <x-ui.button
            type="button"
            variant="subtle"
            x-bind:disabled="$store.recapp.unreadNoticesCount === 0"
            x-on:click="$store.recapp.markAllNoticesRead()"
        >
            Segna tutte come lette
        </x-ui.button>
    </div>
    <div class="grid gap-2">
        <template x-for="n in $store.recapp.userNotices" :key="n.id">
            <div
                class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-line bg-white p-3"
                :class="n.read ? '' : '!bg-[#f4f2ff]'"
            >
                <div>
                    <p class="font-bold" x-text="n.text"></p>
                    <p class="text-muted" x-text="$store.recapp.relative(n.date)"></p>
                </div>
                <template x-if="!n.read">
                    <x-ui.button type="button" variant="subtle" x-on:click="$store.recapp.markNoticeRead(n.id)">
                        Segna come letta
                    </x-ui.button>
                </template>
            </div>
        </template>
        <template x-if="$store.recapp.userNotices.length === 0">
            <p class="text-muted">Non hai ancora notifiche.</p>
        </template>
    </div>
</x-ui.modal>

<x-ui.modal title="Guida RECAPP" open-expr="$store.recapp.helpOpen" close-expr="$store.recapp.helpOpen = false">
    <p class="text-muted">
        RECAPP è la piattaforma di apprendimento attivo del Politecnico di Bari.
        Esplora i tuoi insegnamenti, carica o scarica materiali didattici, segui piani di studio sequenziali con quiz e Spaced Retrieval e partecipa alla community del corso.
    </p>
    <div class="mt-3 flex flex-wrap gap-2">
        <x-ui.button variant="subtle" :href="route('materials.subjects')" x-on:click="$store.recapp.helpOpen = false">
            Esplora le materie
            <x-ui.icon name="chevron-right" :size="16" />
        </x-ui.button>
        <x-ui.button variant="subtle" :href="route('community.index')" x-on:click="$store.recapp.helpOpen = false">
            Vai alla Community
            <x-ui.icon name="chevron-right" :size="16" />
        </x-ui.button>
    </div>
</x-ui.modal>
