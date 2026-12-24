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
