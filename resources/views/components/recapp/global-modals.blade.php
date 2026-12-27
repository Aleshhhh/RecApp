<x-ui.modal title="Guida rapida a RECAPP" open-expr="$store.recapp.helpOpen" close-expr="$store.recapp.helpOpen = false">
    <div class="grid gap-4 text-sm">
        <p class="text-pretty text-muted">
            RecApp organizza lo studio universitario al Politecnico di Bari in quattro passaggi verificati dal server.
        </p>

        <dl class="grid gap-3 rounded-xl border border-line bg-surface p-4">
            <div>
                <dt class="font-bold text-ink">1. Catalogo corsi e materiali</dt>
                <dd class="mt-0.5 text-muted">I corsi obbligatori del tuo CdL sono già attivi; puoi aggiungere esami a scelta e caricare PDF, DOCX, PPTX, PNG o JPG.</dd>
            </div>
            <div>
                <dt class="font-bold text-ink">2. Piani di studio sequenziali</dt>
                <dd class="mt-0.5 text-muted">Completa ogni documento per sbloccare automaticamente il passaggio successivo oppure importa un piano pubblico di un collega.</dd>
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

        @auth
            <div class="grid gap-3 rounded-xl border border-[#dedafb] bg-[#eeebff] p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 font-extrabold text-ink">
                        <x-ui.icon name="sparkles" :size="15" class="text-brand" />
                        Tutorial guidato dell’app
                    </span>
                    <span
                        class="text-xs font-bold text-brand tabular-nums"
                        x-text="`${$store.recapp.guideCompletedCount()}/${$store.recapp.guideTotalCount()} tappe completate`"
                    ></span>
                </div>
                <p class="text-xs text-pretty text-muted">
                    Il tutorial si avvia automaticamente al termine della registrazione e ti accompagna passo dopo passo tra materie, piani di studio, editor, materiali, community, classifiche, badge, profilo e impostazioni.
                </p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button
                        type="button"
                        variant="primary"
                        x-on:click="$store.recapp.startFullTutorial()"
                    >
                        <x-ui.icon name="play" :size="15" />
                        <span x-text="$store.recapp.tutorialActive || $store.recapp.tutorialCompleted ? 'Riavvia tutorial guidato' : 'Avvia tutorial guidato'"></span>
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        variant="secondary"
                        x-show="$store.recapp.hasCurrentPageGuide()"
                        x-on:click="$store.recapp.openCurrentPageGuide()"
                    >
                        Guida di questa pagina
                    </x-ui.button>
                </div>
            </div>
        @endauth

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
