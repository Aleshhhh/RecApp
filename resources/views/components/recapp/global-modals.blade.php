<x-ui.modal title="Guida rapida a RECAPP" open-expr="$store.recapp.helpOpen" close-expr="$store.recapp.helpOpen = false">
    <div class="grid gap-4 text-sm">
        <p class="text-pretty text-muted">
            RecApp organizza lo studio universitario al Politecnico di Bari in quattro passaggi verificati dal server.
        </p>

        <dl class="divide-y divide-line rounded-lg border border-line bg-surface">
            <div class="px-4 py-3">
                <dt class="font-semibold text-ink">1. Catalogo corsi e materiali</dt>
                <dd class="mt-0.5 text-muted">I corsi obbligatori del tuo CdL sono già attivi; puoi aggiungere esami a scelta e caricare PDF, DOCX, PPTX, PNG o JPG.</dd>
            </div>
            <div class="px-4 py-3">
                <dt class="font-semibold text-ink">2. Piani di studio sequenziali</dt>
                <dd class="mt-0.5 text-muted">Completa ogni documento per sbloccare automaticamente il passaggio successivo oppure importa un piano pubblico di un collega.</dd>
            </div>
            <div class="px-4 py-3">
                <dt class="font-semibold text-ink">3. Quiz e Spaced Retrieval</dt>
                <dd class="mt-0.5 text-muted">Supera i quiz (risposta multipla e domande aperte con auto-verifica) per programmare automaticamente la prossima data di ripasso.</dd>
            </div>
            <div class="px-4 py-3">
                <dt class="font-semibold text-ink">4. Community, punti e badge</dt>
                <dd class="mt-0.5 text-muted">Fai domande nei tuoi corsi, segna le risposte corrette come soluzione e accumula punti e streak giornaliere.</dd>
            </div>
        </dl>

        <div class="flex flex-wrap gap-2">
            <x-ui.button variant="primary" :href="route('materials.subjects')" x-on:click="$store.recapp.helpOpen = false">
                Esplora le materie
                <x-ui.icon name="chevron-right" :size="16" />
            </x-ui.button>
            <x-ui.button variant="secondary" :href="route('study-plans.create')" x-on:click="$store.recapp.helpOpen = false">
                Crea un piano di studio
            </x-ui.button>
            <x-ui.button variant="subtle" :href="route('community.index')" x-on:click="$store.recapp.helpOpen = false">
                Vai alla Community
            </x-ui.button>
        </div>
    </div>
</x-ui.modal>
