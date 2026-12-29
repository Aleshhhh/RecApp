<x-ui.modal title="Guida rapida a RecApp" open-expr="$store.recapp.helpOpen" close-expr="$store.recapp.helpOpen = false">
    <div class="grid gap-4 text-sm">
        <x-recapp.page-help />

        @auth
            <div class="grid gap-3 rounded-xl border border-brand/20 bg-brand-soft p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-extrabold text-ink">Tutorial guidato</h3>
                    <span
                        role="status"
                        class="text-xs font-bold text-brand tabular-nums"
                        x-text="$store.tour.done ? 'Completato' : ($store.tour.index > 0 ? `Sei al passaggio ${$store.tour.index + 1} di ${$store.tour.total}` : `${$store.tour.total} passaggi`)"
                    ></span>
                </div>
                <p class="text-xs text-muted">
                    Ti accompagna nelle pagine vere del sito: illumina una cosa alla volta, e per andare avanti premi quella.
                </p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="button" x-show="$store.tour.index > 0" x-on:click="$store.tour.begin($store.tour.index)">
                        <x-ui.icon name="play" :size="15" />
                        Riprendi il tutorial
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" x-on:click="$store.tour.begin()">
                        <span x-text="$store.tour.done || $store.tour.index > 0 ? 'Ricomincia dall’inizio' : 'Avvia il tutorial'"></span>
                    </x-ui.button>
                </div>
            </div>
        @endauth

        <p class="text-muted">
            RecApp organizza lo studio universitario al Politecnico di Bari in quattro passaggi. In ogni pagina il pulsante «Video tutorial» ti mostra come si fa.
        </p>

        <dl class="grid gap-3 rounded-xl border border-line bg-surface p-4">
            <div>
                <dt class="font-bold text-ink">1. Catalogo corsi e materiali</dt>
                <dd class="mt-0.5 text-muted">I corsi obbligatori del tuo CdL sono già attivi; puoi aggiungere esami a scelta e caricare PDF, DOCX, PPTX, PNG o JPG.</dd>
            </div>
            <div>
                <dt class="font-bold text-ink">2. Piani di studio sequenziali</dt>
                <dd class="mt-0.5 text-muted">Un piano è fatto di PDF. Completa ogni documento per sbloccare automaticamente il passaggio successivo oppure importa un piano pubblico di un collega.</dd>
            </div>
            <div>
                <dt class="font-bold text-ink">3. Quiz e Spaced Retrieval</dt>
                <dd class="mt-0.5 text-muted">Supera i quiz (risposta multipla e domande aperte con auto-verifica) per programmare automaticamente la prossima data di ripasso.</dd>
            </div>
            <div>
                <dt class="font-bold text-ink">4. Community, punti e badge</dt>
                <dd class="mt-0.5 text-muted">Fai domande nei tuoi corsi, segna le risposte corrette come soluzione e accumula punti e streak giornaliere.</dd>
            </div>
        </dl>

        <div class="flex flex-wrap gap-2">
            <x-ui.button variant="secondary" :href="route('materials.subjects')" x-on:click="$store.recapp.helpOpen = false">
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
