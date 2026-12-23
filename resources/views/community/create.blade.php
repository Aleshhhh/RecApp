@extends('layouts.app')

@section('title', 'Nuova discussione')

@section('content')
    <div x-data="recappThreadCreate()">
        <template x-if="!subject">
            <x-ui.empty title="Scegli una materia" description="Apri la sua Community per creare una discussione.">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Vai alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        </template>

        <template x-if="subject">
            <div>
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="mb-2 font-bold text-brand" x-text="subject.name"></p>
                        <h1 class="font-display text-3xl font-extrabold tracking-[-.045em] md:text-4xl">Nuova discussione</h1>
                        <p class="mt-2 max-w-3xl text-muted">Verifica prima se esiste una domanda simile nella community della materia, poi condividi la tua.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('community.store') }}" x-on:submit.prevent="submit($event)" class="grid max-w-3xl gap-4 rounded-2xl border border-line bg-white p-5">
                    @csrf
                    <x-ui.honeypot />
                    <p class="font-bold text-brand" x-text="`Passaggio ${stage + 1} di 2`"></p>

                    <x-ui.label title="Titolo">
                        <x-ui.input name="title" autofocus required maxlength="120" x-model="title" />
                    </x-ui.label>

                    <template x-if="!stage">
                        <div class="rounded-xl bg-surface p-4" aria-live="polite">
                            <h2 class="font-display font-extrabold">Discussioni simili</h2>
                            <p class="mt-1 text-muted" x-text="similar.length ? 'Se trovi la tua domanda, puoi partecipare a una discussione già aperta.' : 'Nessuna corrispondenza per ora.'"></p>
                            <template x-for="{ t } in similar" :key="t.id">
                                <a class="flex min-h-11 items-center font-bold text-brand hover:underline" :href="`/threads/${t.id}`" x-text="t.title"></a>
                            </template>
                        </div>
                    </template>

                    <template x-if="stage === 1">
                        <div class="grid gap-4">
                            <x-recapp.markdown-editor label="Testo della discussione" model="text" name="text" />
                            <x-ui.label title="Tag separati da virgole">
                                <x-ui.input name="tags" maxlength="120" />
                            </x-ui.label>
                            <x-ui.label title="Allegato (facoltativo, max 1 MB)">
                                <x-ui.input :safe="false" name="file" type="file" accept=".pdf,.png,.jpg,.jpeg,.gif,.webp,.txt" />
                            </x-ui.label>
                        </div>
                    </template>

                    <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

                    <div class="flex flex-wrap gap-2">
                        <template x-if="stage > 0">
                            <x-ui.button type="button" variant="secondary" x-on:click="stage = 0">Indietro</x-ui.button>
                        </template>
                        <x-ui.button type="submit" variant="primary" x-bind:disabled="busy">
                            <span x-text="busy ? 'Pubblicazione…' : (stage ? 'Pubblica discussione' : (similar.length ? 'Continua con un nuovo thread' : 'Continua'))"></span>
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </template>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappThreadCreate', () => ({
        subject: null,
        title: '',
        text: '',
        stage: 0,
        error: '',
        busy: false,
        init() {
            const sid = new URLSearchParams(window.location.search).get('subject') || '';
            this.subject = this.$store.recapp.subjectOf(sid) || null;
        },
        get similar() {
            if (!this.subject) return [];
            const store = this.$store.recapp;
            const words = this.title
                .toLowerCase()
                .split(/[^\p{L}\p{N}]+/u)
                .filter((w) => w.length >= 3);
            if (!words.length) return [];
            return store.state.threads
                .filter((t) => t.subject === this.subject.id)
                .map((t) => ({
                    t,
                    n: words.filter((w) =>
                        `${t.title} ${t.text} ${t.tags.join(' ')} ${store.fullName(store.personById(t.author))}`
                            .toLowerCase()
                            .includes(w)
                    ).length,
                }))
                .filter((x) => x.n > 0)
                .sort((a, b) => b.n - a.n)
                .slice(0, 4);
        },
        async submit(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.error = check.message;
                return;
            }
            const store = this.$store.recapp;
            const me = store.me;
            if (!me || !this.subject) return;
            this.error = '';
            const cleanTitle = window.RecAppSecurity.sanitizeText(this.title).trim();
            if (cleanTitle.length < 5) {
                this.error = 'Inserisci un titolo di almeno 5 caratteri.';
                return;
            }
            if (!this.stage) {
                this.stage = 1;
                return;
            }
            const cleanText = window.RecAppSecurity.sanitizeText(this.text, { allowNewlines: true }).trim();
            if (!cleanText) {
                this.error = 'Scrivi il testo della discussione.';
                return;
            }
            const data = new FormData(e.target);
            this.busy = true;
            try {
                const file = data.get('file');
                const attachments =
                    file instanceof File && file.size
                        ? [{ name: window.RecAppSecurity.sanitizeText(file.name), data: await store.readFile(file) }]
                        : [];
                const tags = [
                    ...new Set(
                        window.RecAppSecurity.sanitizeText(String(data.get('tags') || ''))
                            .split(',')
                            .map((x) => x.trim())
                            .filter(Boolean)
                    ),
                ].slice(0, 5);
                const t = {
                    id: window.RecAppHelpers.uid(),
                    author: me.id,
                    title: cleanTitle,
                    text: cleanText,
                    date: new Date().toISOString(),
                    subject: this.subject.id,
                    tags,
                    views: 0,
                    replies: [],
                    attachments,
                };
                store.mutate((s) => ({ ...s, threads: [t, ...s.threads] }));
                store.toast('Discussione pubblicata.');
                window.location.href = `/threads/${t.id}`;
            } catch (err) {
                this.error = err instanceof Error ? err.message : 'Allegato non disponibile.';
            } finally {
                this.busy = false;
            }
        },
    }));
});
@endscript
