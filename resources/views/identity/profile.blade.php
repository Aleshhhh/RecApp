@extends('layouts.app')

@section('title', 'Il mio profilo')

@section('content')
    <div x-data="recappProfile()">
        <x-ui.title title="Il mio profilo" description="Le tue informazioni, la cronologia e i contributi a RECAPP.">
            <x-slot:action>
                <x-ui.button type="button" variant="primary" x-on:click="openEdit()">
                    <x-ui.icon name="pencil" :size="16" />
                    Modifica profilo
                </x-ui.button>
            </x-slot:action>
        </x-ui.title>

        <template x-if="$store.recapp.me">
            <div>
                <div class="mb-5 grid gap-4 md:grid-cols-[1.5fr_1fr]">
                    <x-ui.panel class="flex flex-wrap items-center gap-4 p-5">
                        <x-ui.avatar person="$store.recapp.me" size="size-16" />
                        <div>
                            <h2 class="font-display text-2xl font-extrabold" x-text="$store.recapp.fullName($store.recapp.me)"></h2>
                            <p class="text-muted" x-text="`@${$store.recapp.me.username}`"></p>
                            <p class="mt-2 flex items-center gap-2 font-bold">
                                <x-ui.icon name="graduation-cap" :size="17" class="shrink-0 text-brand" />
                                <span x-text="`${$store.recapp.universityName($store.recapp.me.university)} · ${$store.recapp.me.degree}`"></span>
                            </p>
                            <p class="mt-1 text-muted" x-text="`Immatricolazione ${$store.recapp.academicLabel($store.recapp.me.enrollment)} · ${$store.recapp.yearLabel($store.recapp.me)}`"></p>
                        </div>
                    </x-ui.panel>

                    <x-ui.panel class="grid gap-2 p-5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex items-center gap-2 font-bold">
                                <x-ui.icon name="zap" :size="20" class="text-brand" />
                                <span x-text="`${stats.points.toLocaleString('it-IT')} punti`"></span>
                            </span>
                            <x-ui.pill><span x-text="`Livello ${$store.recapp.level(stats.points)}`"></span></x-ui.pill>
                        </div>
                        <p class="text-muted" x-text="`${stats.pdf} PDF completati · ${stats.quiz} quiz superati`"></p>
                        <x-ui.progress-bar expr="100 * (stats.points % 250) / 250" />
                        <p class="text-muted" x-text="`${250 - (stats.points % 250)} punti al prossimo livello`"></p>
                    </x-ui.panel>
                </div>

                @php
                    $tabLabels = ['Attività recente', 'Cronologia punti', 'Piani creati', 'Piani completati', 'Materiali caricati', 'Thread pubblicati', 'Risposte'];
                @endphp
                <x-ui.tabs :options="$tabLabels" active-expr="tab" on-select-expr="setTab($val)" />

                <div class="mt-4">
                    <template x-if="tab === labels[0] || tab === labels[1]">
                        <x-ui.panel class="px-5">
                            <x-recapp.activity-list items-expr="tab === labels[0] ? recentEntries : pointEntries" />
                        </x-ui.panel>
                    </template>

                    <template x-if="tab !== labels[0] && tab !== labels[1]">
                        <div>
                            <template x-if="activeItems.length">
                                <x-ui.panel class="divide-y divide-line px-4">
                                    <template x-for="item in activeItems" :key="item.key">
                                        <a class="flex min-h-11 items-center py-2 font-bold break-words text-brand hover:underline" :href="item.to" x-text="item.title"></a>
                                    </template>
                                </x-ui.panel>
                            </template>
                            <template x-if="!activeItems.length">
                                <x-ui.empty title="Nessun contributo in questa sezione" />
                            </template>
                        </div>
                    </template>
                </div>

                <x-ui.modal title="Modifica profilo" open-expr="edit !== null" close-expr="edit = null">
                    <template x-if="edit">
                        <form method="POST" action="{{ route('identity.profile.update') }}" class="grid gap-3" x-on:submit.prevent="saveProfile($event)">
                            @csrf
                            <x-ui.honeypot />
                            <x-ui.label title="Nome">
                                <x-ui.input name="first" required maxlength="50" x-model="edit.first" />
                            </x-ui.label>
                            <x-ui.label title="Cognome">
                                <x-ui.input name="last" required maxlength="50" x-model="edit.last" />
                            </x-ui.label>
                            <x-ui.label title="Username">
                                <x-ui.input name="username" required maxlength="50" x-model="edit.username" />
                            </x-ui.label>
                            <x-ui.label title="Avatar (facoltativo, max 1 MB)">
                                <x-ui.input :safe="false" name="avatar" type="file" accept=".png,.jpg,.jpeg,.gif,.webp" x-on:change="handleAvatar($event)" />
                            </x-ui.label>
                            <template x-if="edit.avatar">
                                <x-ui.button type="button" variant="secondary" class="justify-self-start" x-on:click="edit.avatar = undefined">
                                    Rimuovi avatar
                                </x-ui.button>
                            </template>
                            <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>
                            <x-ui.button type="submit" variant="primary" class="justify-self-start">Salva profilo</x-ui.button>
                        </form>
                    </template>
                </x-ui.modal>
            </div>
        </template>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappProfile', () => ({
        labels: ['Attività recente', 'Cronologia punti', 'Piani creati', 'Piani completati', 'Materiali caricati', 'Thread pubblicati', 'Risposte'],
        keys: ['attivita', 'punti', 'piani-creati', 'piani-completati', 'materiali', 'thread', 'risposte'],
        tab: '',
        edit: null,
        error: '',
        init() {
            const scheda = new URLSearchParams(window.location.search).get('scheda') || '';
            const idx = this.keys.indexOf(scheda);
            this.tab = this.labels[idx >= 0 ? idx : 0];
        },
        setTab(label) {
            this.tab = label;
            const url = new URL(window.location.href);
            url.searchParams.set('scheda', this.keys[this.labels.indexOf(label)] || 'attivita');
            window.history.replaceState({}, '', url);
        },
        get stats() {
            const me = this.$store.recapp.me;
            return this.$store.recapp.ranking().find((x) => x.p.id === me?.id) || { points: 0, pdf: 0, quiz: 0 };
        },
        get myEntries() {
            const me = this.$store.recapp.me;
            return this.$store.recapp.state.entries
                .filter((e) => e.person === me?.id)
                .sort((a, b) => b.date.localeCompare(a.date));
        },
        get recentEntries() {
            return this.myEntries.filter((e) => !e.key.startsWith('history-')).slice(0, 12);
        },
        get pointEntries() {
            return this.myEntries.filter((e) => e.points > 0);
        },
        get activeItems() {
            const store = this.$store.recapp;
            const me = store.me;
            if (!me) return [];
            const lists = [
                store.state.plans.filter((p) => p.author === me.id && !p.draft).map((p) => ({ key: p.id, to: `/plans/${p.id}`, title: p.title })),
                store.state.plans.filter((p) => store.percent(p, store.state.progress[store.progressKey(me.id, p.id)]) === 100).map((p) => ({ key: p.id, to: `/plans/${p.id}`, title: p.title })),
                store.state.materials.filter((m) => m.author === me.id).map((m) => ({ key: m.id, to: `/materials?document=${encodeURIComponent(m.id)}`, title: m.title })),
                store.state.threads.filter((t) => t.author === me.id).map((t) => ({ key: t.id, to: `/threads/${t.id}`, title: t.title })),
                store.state.threads.flatMap((t) => t.replies.filter((r) => r.author === me.id).map((r) => ({ key: r.id, to: `/threads/${t.id}`, title: `${t.title} · ${store.relative(r.date)}` }))),
            ];
            return lists[this.labels.indexOf(this.tab) - 2] || [];
        },
        openEdit() {
            this.error = '';
            this.edit = { ...this.$store.recapp.me };
        },
        async handleAvatar(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            try {
                if (!/^image\/(png|jpeg|gif|webp)$/.test(file.type)) {
                    throw new Error('Seleziona un’immagine valida.');
                }
                const avatar = await this.$store.recapp.readFile(file);
                if (this.edit) {
                    this.edit.avatar = avatar;
                }
                this.error = '';
            } catch (err) {
                this.error = err instanceof Error ? err.message : 'Avatar non caricato.';
            }
        },
        saveProfile(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.error = check.message;
                return;
            }
            const me = this.$store.recapp.me;
            const first = window.RecAppSecurity.sanitizeText(this.edit.first).trim();
            const last = window.RecAppSecurity.sanitizeText(this.edit.last).trim();
            const username = window.RecAppSecurity.sanitizeText(this.edit.username).trim();
            if (!first || !last || !username) {
                this.error = 'Completa nome, cognome e username.';
                return;
            }
            if (this.$store.recapp.state.people.some((p) => p.id !== me.id && p.username.toLowerCase() === username.toLowerCase())) {
                this.error = 'Username già utilizzato.';
                return;
            }
            const updated = { ...this.edit, first, last, username };
            this.$store.recapp.mutate((s) => ({
                ...s,
                people: s.people.map((p) => (p.id === updated.id ? updated : p)),
            }));
            this.edit = null;
            this.$store.recapp.toast('Profilo aggiornato.');
        },
    }));
});
@endscript
