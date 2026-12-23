@props(['subjectId'])

<div
    class="space-y-4"
    x-data="{
        subject: @js($subjectId),
        query: '',
        difficulty: '',
        duration: '',
        order: 'rating',
        page: 1,
        view: new URLSearchParams(window.location.search).get('tab') || '',
        setView(val) {
            this.view = val;
            this.page = 1;
            const url = new URL(window.location.href);
            if (val) url.searchParams.set('tab', val);
            else url.searchParams.delete('tab');
            window.history.replaceState({}, '', url);
        },
        get matches() {
            const store = this.$store.recapp;
            const meId = store.me?.id || '';
            const q = this.query.toLowerCase();
            return store.state.plans
                .filter(p => {
                    if (p.subject !== this.subject) return false;
                    if (this.view === 'bozze') return p.draft && p.author === meId;
                    if (p.draft) return false;
                    const pr = store.state.progress[store.progressKey(meId, p.id)];
                    if (this.view === 'creati') return p.author === meId;
                    if (this.view === 'seguendo') return !!pr && store.percent(p, pr) < 100;
                    if (this.view === 'completati') return store.percent(p, pr) === 100;
                    return true;
                })
                .filter(p => (!this.difficulty || p.difficulty === this.difficulty)
                    && (!this.duration || (this.duration === 'short' ? p.minutes <= 120 : p.minutes > 120))
                    && `${p.title} ${p.description}`.toLowerCase().includes(q))
                .sort((a, b) => this.order === 'new'
                    ? b.date.localeCompare(a.date)
                    : this.order === 'people'
                        ? store.followers(b) - store.followers(a)
                        : b.rating - a.rating || store.followers(b) - store.followers(a));
        },
        get maxPage() {
            return Math.max(1, Math.ceil(this.matches.length / 4));
        },
        get currentPage() {
            return Math.min(this.page, this.maxPage);
        },
        get paged() {
            return this.matches.slice((this.currentPage - 1) * 4, this.currentPage * 4);
        }
    }"
>
    <div class="flex justify-end">
        <x-ui.button variant="primary" :href="route('study-plans.create', ['subject' => $subjectId])">
            <x-ui.icon name="plus" :size="17" />
            Crea piano
        </x-ui.button>
    </div>

    <x-ui.panel class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.search-field placeholder="Cerca piani della materia…" model="query" x-on:input="page = 1" />
        <x-ui.select aria-label="Mostra piani" x-on:change="setView($event.target.value)" x-bind:value="view">
            <option value="">Tutti i piani</option>
            <option value="seguendo">Sto seguendo</option>
            <option value="creati">Creati da me</option>
            <option value="bozze">Le mie bozze</option>
            <option value="completati">Completati</option>
        </x-ui.select>
        <x-ui.select aria-label="Difficoltà" x-model="difficulty" x-on:change="page = 1">
            <option value="">Tutte le difficoltà</option>
            <option value="Base">Base</option>
            <option value="Intermedio">Intermedio</option>
            <option value="Avanzato">Avanzato</option>
        </x-ui.select>
        <x-ui.select aria-label="Durata" x-model="duration" x-on:change="page = 1">
            <option value="">Tutte le durate</option>
            <option value="short">Fino a 2 ore</option>
            <option value="long">Più di 2 ore</option>
        </x-ui.select>
        <x-ui.select aria-label="Ordinamento" x-model="order" x-on:change="page = 1">
            <option value="rating">Più popolari</option>
            <option value="new">Più recenti</option>
            <option value="people">Più iscritti</option>
        </x-ui.select>
    </x-ui.panel>

    <template x-if="matches.length">
        <div class="grid gap-3 md:grid-cols-2">
            <template x-for="p in paged" :key="p.id">
                <x-recapp.plan-card plan-expr="p" />
            </template>
        </div>
    </template>

    <template x-if="!matches.length">
        <x-ui.empty />
    </template>

    <template x-if="maxPage > 1">
        <div class="flex items-center justify-center gap-3">
            <x-ui.button type="button" variant="secondary" x-bind:disabled="currentPage === 1" x-on:click="page = currentPage - 1">Precedente</x-ui.button>
            <span x-text="`Pagina ${currentPage} di ${maxPage}`"></span>
            <x-ui.button type="button" variant="secondary" x-bind:disabled="currentPage === maxPage" x-on:click="page = currentPage + 1">Successiva</x-ui.button>
        </div>
    </template>
</div>
