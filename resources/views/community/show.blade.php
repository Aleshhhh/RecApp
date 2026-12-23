@extends('layouts.app')

@section('title', 'Discussione')

@section('content')
    <div x-data="recappThreadDetail({ threadId: @js($threadId) })">
        <template x-if="!thread">
            <x-ui.empty title="Discussione non trovata">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Torna alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        </template>

        <template x-if="thread && $store.recapp.me">
            <div class="space-y-5">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="mb-2 font-bold text-brand" x-text="$store.recapp.subjectName(thread.subject)"></p>
                        <h1 class="font-display text-3xl font-extrabold tracking-[-.045em] md:text-4xl" x-text="thread.title"></h1>
                    </div>
                </div>

                <x-ui.panel class="p-5">
                    <div class="mb-4 flex flex-wrap items-center gap-3">
                        <x-ui.avatar person="$store.recapp.personById(thread.author)" />
                        <div class="flex-1">
                            <p class="font-bold" x-text="$store.recapp.fullName($store.recapp.personById(thread.author))"></p>
                            <p class="text-muted" x-text="`${$store.recapp.dateLabel(thread.date)} · ${thread.views} visualizzazioni`"></p>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold" :class="$store.recapp.toneClass(thread.solution ? 'teal' : 'blue')" x-text="thread.solution ? 'Risolta' : 'Aperta'"></span>
                        <template x-if="$store.recapp.me.id !== thread.author">
                            <x-ui.button
                                type="button"
                                variant="secondary"
                                x-bind:disabled="$store.recapp.state.reports.includes(`${$store.recapp.me.id}:${thread.id}`)"
                                x-on:click="report(thread.id)"
                            >
                                <x-ui.icon name="flag" :size="16" />
                                Segnala
                            </x-ui.button>
                        </template>
                    </div>
                    <p class="leading-relaxed break-words whitespace-pre-wrap" x-html="formatSafe(thread.text)"></p>
                    <x-recapp.attachments files-expr="thread.attachments" />
                    <div class="mt-3 flex flex-wrap gap-2">
                        <template x-for="tag in thread.tags" :key="tag">
                            <x-ui.pill><span x-text="tag"></span></x-ui.pill>
                        </template>
                    </div>
                </x-ui.panel>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-xl font-extrabold" x-text="`${sortedReplies.length} risposte`"></h2>
                    <x-ui.select aria-label="Ordina le risposte" class="!w-auto" x-model="order">
                        <option value="old">Prima le meno recenti</option>
                        <option value="new">Prima le più recenti</option>
                        <option value="likes">Più apprezzate</option>
                    </x-ui.select>
                </div>

                <template x-if="sortedReplies.length">
                    <div class="space-y-4">
                        <template x-for="r in sortedReplies" :key="r.id">
                            <x-ui.panel class="p-5">
                                <div class="mb-3 flex flex-wrap items-center gap-3">
                                    <x-ui.avatar person="$store.recapp.personById(r.author)" />
                                    <div>
                                        <p class="font-bold" x-text="$store.recapp.fullName($store.recapp.personById(r.author))"></p>
                                        <p class="text-muted" x-text="$store.recapp.dateLabel(r.date)"></p>
                                    </div>
                                    <template x-if="thread.solution === r.id">
                                        <x-ui.pill tone="teal">
                                            <x-ui.icon name="check" :size="14" />
                                            Soluzione
                                        </x-ui.pill>
                                    </template>
                                </div>
                                <p class="leading-relaxed break-words whitespace-pre-wrap" x-html="formatSafe(r.text)"></p>
                                <x-recapp.attachments files-expr="r.attachments" />
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-ui.button
                                        type="button"
                                        variant="secondary"
                                        x-bind:aria-pressed="isLiked(r.id).toString()"
                                        x-bind:disabled="$store.recapp.me.id === r.author"
                                        x-on:click="toggleLike(r)"
                                    >
                                        <x-ui.icon name="thumbs-up" :size="16" />
                                        <span x-text="`${likesCount(r)} Mi piace`"></span>
                                    </x-ui.button>
                                    <template x-if="$store.recapp.me.id !== r.author">
                                        <x-ui.button
                                            type="button"
                                            variant="secondary"
                                            x-bind:disabled="$store.recapp.state.reports.includes(`${$store.recapp.me.id}:${r.id}`)"
                                            x-on:click="report(r.id)"
                                        >
                                            <x-ui.icon name="flag" :size="15" />
                                            Segnala
                                        </x-ui.button>
                                    </template>
                                    <template x-if="$store.recapp.me.id === thread.author && $store.recapp.me.id !== r.author && thread.solution !== r.id">
                                        <x-ui.button type="button" variant="secondary" x-on:click="markSolution(r)">
                                            <x-ui.icon name="check" :size="16" />
                                            Segna come soluzione
                                        </x-ui.button>
                                    </template>
                                </div>
                            </x-ui.panel>
                        </template>
                    </div>
                </template>

                <template x-if="!sortedReplies.length">
                    <x-ui.empty title="Ancora nessuna risposta" description="Partecipa per primo alla discussione." />
                </template>

                <form method="POST" action="{{ route('community.reply', ['id' => $threadId]) }}" x-on:submit.prevent="sendReply($event)" class="grid gap-4 rounded-2xl border border-line bg-white p-5">
                    @csrf
                    <x-ui.honeypot />
                    <x-recapp.markdown-editor label="Scrivi una risposta" model="text" name="text" />
                    <x-ui.label title="Allegato (facoltativo, max 1 MB)">
                        <x-ui.input :safe="false" type="file" name="file" accept=".pdf,.png,.jpg,.jpeg,.gif,.webp,.txt" />
                    </x-ui.label>
                    <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>
                    <x-ui.button type="submit" variant="primary" class="justify-self-start" x-bind:disabled="busy">
                        <span x-text="busy ? 'Invio…' : 'Pubblica risposta'"></span>
                    </x-ui.button>
                </form>
            </div>
        </template>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappThreadDetail', ({ threadId }) => ({
        threadId,
        text: '',
        order: 'old',
        busy: false,
        error: '',
        seen: false,
        init() {
            if (!this.seen && this.thread) {
                this.seen = true;
                this.$store.recapp.mutate((s) => ({
                    ...s,
                    threads: s.threads.map((x) => (x.id === this.threadId ? { ...x, views: x.views + 1 } : x)),
                }));
            }
        },
        get thread() {
            return this.$store.recapp.state.threads.find((x) => x.id === this.threadId) || null;
        },
        formatSafe(str) {
            return window.RecAppSecurity.formatSafeMarkdown(str);
        },
        likesCount(r) {
            return r.likes + this.$store.recapp.state.likes.filter((k) => k.endsWith(`:${r.id}`)).length;
        },
        isLiked(replyId) {
            const me = this.$store.recapp.me;
            return !!me && this.$store.recapp.state.likes.includes(`${me.id}:${replyId}`);
        },
        get sortedReplies() {
            if (!this.thread) return [];
            return [...this.thread.replies].sort((a, b) =>
                this.order === 'likes'
                    ? this.likesCount(b) - this.likesCount(a)
                    : this.order === 'new'
                        ? b.date.localeCompare(a.date)
                        : a.date.localeCompare(b.date)
            );
        },
        report(itemId) {
            const me = this.$store.recapp.me;
            if (!me) return;
            const key = `${me.id}:${itemId}`;
            this.$store.recapp.mutate((s) => (s.reports.includes(key) ? s : { ...s, reports: [...s.reports, key] }));
            this.$store.recapp.toast('Segnalazione registrata in questa demo.');
        },
        toggleLike(r) {
            const store = this.$store.recapp;
            const me = store.me;
            if (!me || me.id === r.author) return;
            const key = `${me.id}:${r.id}`;
            store.mutate((s) => {
                const has = s.likes.includes(key);
                const next = { ...s, likes: has ? s.likes.filter((x) => x !== key) : [...s.likes, key] };
                return has
                    ? next
                    : store.awardInState(next, {
                        key: `useful:${r.id}`,
                        person: r.author,
                        subject: this.thread.subject,
                        kind: 'reply',
                        text: 'Risposta utile in community',
                        points: 10,
                    });
            });
        },
        markSolution(r) {
            const store = this.$store.recapp;
            store.mutate((s) => {
                const next = {
                    ...s,
                    threads: s.threads.map((x) => (x.id === this.thread.id ? { ...x, solution: r.id } : x)),
                };
                const key = `solution:${this.thread.id}:${r.id}`;
                return s.entries.some((e) => e.key === key)
                    ? next
                    : store.notifyInState(
                        store.awardInState(next, {
                            key,
                            person: r.author,
                            subject: this.thread.subject,
                            kind: 'reply',
                            text: 'Risposta contrassegnata come soluzione',
                            points: 25,
                        }),
                        r.author,
                        `La tua risposta è la soluzione: ${this.thread.title}`
                    );
            });
            store.toast('Soluzione impostata.');
        },
        async sendReply(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.error = check.message;
                return;
            }
            const cleanText = window.RecAppSecurity.sanitizeText(this.text, { allowNewlines: true }).trim();
            if (!cleanText) {
                this.error = 'Scrivi una risposta.';
                return;
            }
            const store = this.$store.recapp;
            const me = store.me;
            const data = new FormData(e.target);
            this.busy = true;
            this.error = '';
            try {
                const file = data.get('file');
                const attachments =
                    file instanceof File && file.size
                        ? [{ name: window.RecAppSecurity.sanitizeText(file.name), data: await store.readFile(file) }]
                        : [];
                const r = {
                    id: window.RecAppHelpers.uid(),
                    author: me.id,
                    date: new Date().toISOString(),
                    text: cleanText,
                    likes: 0,
                    attachments,
                };
                store.mutate((s) => {
                    const next = {
                        ...s,
                        threads: s.threads.map((x) => (x.id === this.thread.id ? { ...x, replies: [...x.replies, r] } : x)),
                    };
                    return this.thread.author !== me.id
                        ? store.notifyInState(
                            store.awardInState(next, {
                                key: `reply:${r.id}`,
                                person: this.thread.author,
                                subject: this.thread.subject,
                                kind: 'reply',
                                text: 'Nuova risposta al tuo thread',
                                points: 0,
                            }),
                            this.thread.author,
                            `Nuova risposta: ${this.thread.title}`
                        )
                        : next;
                });
                this.text = '';
                e.target.reset();
                store.toast('Risposta pubblicata.');
            } catch (err) {
                this.error = err instanceof Error ? err.message : 'Invio non riuscito.';
            } finally {
                this.busy = false;
            }
        },
    }));
});
@endscript
