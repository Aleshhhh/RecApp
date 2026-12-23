@props(['subjectId'])

<div
    class="space-y-4"
    x-data="{
        subject: @js($subjectId),
        query: '',
        period: '',
        author: '',
        order: 'new',
        popular: false,
        get threads() {
            return this.$store.recapp.state.threads.filter(t => t.subject === this.subject);
        },
        get authors() {
            return this.$store.recapp.state.people.filter(p => this.threads.some(t => t.author === p.id));
        },
        get list() {
            const store = this.$store.recapp;
            const q = this.query.toLowerCase();
            return this.threads
                .filter(t => (!this.author || t.author === this.author)
                    && (!this.period || Date.now() - new Date(t.date).getTime() <= Number(this.period) * 86400000)
                    && (!this.popular || t.views >= 100 || t.replies.length >= 3)
                    && `${t.title} ${t.text} ${t.tags.join(' ')} ${store.fullName(store.personById(t.author))}`.toLowerCase().includes(q))
                .sort((a, b) => this.order === 'popular'
                    ? b.views - a.views
                    : this.order === 'replies'
                        ? b.replies.length - a.replies.length
                        : this.order === 'old'
                            ? a.date.localeCompare(b.date)
                            : b.date.localeCompare(a.date));
        }
    }"
>
    <div class="flex justify-end">
        <x-ui.button variant="primary" :href="route('community.create', ['subject' => $subjectId])">
            <x-ui.icon name="plus" :size="16" />
            Nuova discussione
        </x-ui.button>
    </div>

    <x-ui.panel class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.search-field placeholder="Cerca nella community della materia…" model="query" />
        <x-ui.select aria-label="Periodo" x-model="period">
            <option value="">Qualsiasi data</option>
            <option value="7">Ultimi 7 giorni</option>
            <option value="30">Ultimi 30 giorni</option>
        </x-ui.select>
        <x-ui.select aria-label="Autore" x-model="author">
            <option value="">Tutti gli autori</option>
            <template x-for="p in authors" :key="p.id">
                <option :value="p.id" x-text="$store.recapp.fullName(p)"></option>
            </template>
        </x-ui.select>
        <x-ui.select aria-label="Ordinamento" x-model="order">
            <option value="new">Più recenti</option>
            <option value="old">Meno recenti</option>
            <option value="popular">Più viste</option>
            <option value="replies">Più risposte</option>
        </x-ui.select>
        <label class="flex min-h-11 items-center gap-2">
            <input type="checkbox" x-model="popular">
            Solo discussioni popolari
        </label>
    </x-ui.panel>

    <template x-if="list.length">
        <div class="grid gap-3 md:grid-cols-2">
            <template x-for="t in list" :key="t.id">
                <x-recapp.thread-card thread-expr="t" />
            </template>
        </div>
    </template>
    <template x-if="!list.length">
        <x-ui.empty />
    </template>
</div>
