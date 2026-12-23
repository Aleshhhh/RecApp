@extends('layouts.app')

@section('title', 'Lettore del piano')

@section('content')
    <div x-data="recappPlanPlayer({ planId: @js($planId) })">
        <template x-if="!plan">
            <x-ui.empty title="Piano non trovato">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Torna alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        </template>

        <template x-if="plan">
            <div>
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="mb-2 font-bold text-brand" x-text="$store.recapp.subjectName(plan.subject)"></p>
                        <h1 class="font-display text-3xl font-extrabold tracking-[-.045em] md:text-4xl" x-text="plan.title"></h1>
                        <p class="mt-2 max-w-3xl text-muted" x-text="plan.description"></p>
                    </div>
                    <template x-if="plan.author === $store.recapp.me?.id">
                        <a
                            :href="`/plans/create?edit=${encodeURIComponent(plan.id)}`"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
                        >
                            Modifica piano
                        </a>
                    </template>
                </div>

                <x-ui.panel class="mb-5 flex flex-wrap items-center gap-x-5 gap-y-3 p-4 text-muted">
                    <span class="font-bold text-ink" x-text="`Di ${$store.recapp.fullName($store.recapp.personById(plan.author))}`"></span>
                    <x-ui.pill><span x-text="plan.difficulty"></span></x-ui.pill>
                    <span class="flex items-center gap-1.5">
                        <x-ui.icon name="clock-3" :size="16" />
                        <span x-text="`${plan.minutes} min`"></span>
                    </span>
                    <span x-text="`${counts.pdf} PDF · ${counts.quiz} quiz`"></span>
                    <span class="flex items-center gap-1.5">
                        <x-ui.icon name="users" :size="16" />
                        <span x-text="`${$store.recapp.followers(plan)} studenti`"></span>
                    </span>
                    <span class="flex items-center gap-1.5">
                        <x-ui.icon name="star" :size="16" />
                        <span x-text="plan.rating ? plan.rating.toFixed(1).replace('.', ',') : 'Non valutato'"></span>
                    </span>
                </x-ui.panel>

                <div class="grid items-start gap-4 xl:grid-cols-[265px_minmax(0,1fr)]">
                    <aside class="rounded-2xl border border-line bg-white p-4">
                        <h2 class="mb-2 font-display text-lg font-extrabold">Indice dei contenuti</h2>
                        <div class="mb-2 flex justify-between gap-2 text-muted">
                            <span>Progressione</span>
                            <strong class="text-brand" x-text="`${value}%`"></strong>
                        </div>
                        <x-ui.progress-bar expr="value" />
                        <ol class="mt-4 grid gap-1">
                            <template x-for="(x, i) in plan.items" :key="x.id">
                                <li>
                                    <button
                                        type="button"
                                        class="flex min-h-11 w-full items-center gap-2 rounded-xl px-2 py-2 text-left disabled:hover:bg-transparent"
                                        :class="isCurrent(x.id) ? 'bg-[#eeecff] text-brand' : 'text-muted hover:bg-surface'"
                                        :aria-current="isCurrent(x.id) ? 'step' : undefined"
                                        x-bind:disabled="!isAvailable(i)"
                                        x-on:click="selectItem(x.id)"
                                    >
                                        <template x-if="isDone(x.id)"><x-ui.icon name="check" :size="17" class="shrink-0" /></template>
                                        <template x-if="!isDone(x.id) && !isAvailable(i)"><x-ui.icon name="lock-keyhole" :size="17" class="shrink-0" /></template>
                                        <template x-if="!isDone(x.id) && isAvailable(i) && x.kind === 'pdf'"><x-ui.icon name="file-text" :size="17" class="shrink-0" /></template>
                                        <template x-if="!isDone(x.id) && isAvailable(i) && x.kind === 'quiz'"><x-ui.icon name="circle-help" :size="17" class="shrink-0" /></template>
                                        <span class="min-w-0 break-words">
                                            <strong class="block" x-text="`${i + 1}. ${itemLabel(x)}`"></strong>
                                            <span class="block" x-text="isDone(x.id) ? 'Completato' : !isAvailable(i) ? 'Bloccato' : isCurrent(x.id) ? 'In corso' : 'Disponibile'"></span>
                                        </span>
                                    </button>
                                </li>
                            </template>
                        </ol>
                    </aside>

                    <section class="min-w-0 rounded-2xl border border-line bg-white p-4 sm:p-5">
                        <template x-if="!progress">
                            <div class="grid justify-items-start gap-3 py-4">
                                <h2 class="font-display text-xl font-extrabold">Segui questo piano</h2>
                                <p class="text-muted">Avvia il percorso per sbloccare il primo contenuto. I passaggi successivi si aprono quando completi quello precedente.</p>
                                <x-ui.button type="button" variant="primary" x-bind:disabled="!plan.items.length" x-on:click="startPlan()">
                                    <x-ui.icon name="play" :size="16" />
                                    Inizia il piano
                                </x-ui.button>
                            </div>
                        </template>

                        <template x-if="progress && item">
                            <div>
                                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="font-display text-xl font-extrabold break-words" x-text="itemLabel(item)"></h2>
                                    <template x-if="value === 100">
                                        <x-ui.pill tone="teal">Piano completato</x-ui.pill>
                                    </template>
                                </div>

                                <template x-if="item.kind === 'quiz'">
                                    <div :key="item.id">
                                        <x-recapp.quiz-player />
                                    </div>
                                </template>

                                <template x-if="item.kind === 'pdf' && doc">
                                    <div>
                                        <x-recapp.pdf-viewer material-expr="doc" />
                                        <div class="mt-4 flex flex-wrap items-center gap-2">
                                            <template x-if="isDone(item.id)">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <x-ui.pill tone="teal">
                                                        <x-ui.icon name="check" :size="15" />
                                                        PDF completato
                                                    </x-ui.pill>
                                                    <template x-if="nextItem">
                                                        <x-ui.button type="button" variant="primary" x-on:click="selectItem(nextItem.id)">
                                                            Contenuto successivo
                                                            <x-ui.icon name="arrow-right" :size="16" />
                                                        </x-ui.button>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="!isDone(item.id)">
                                                <form method="POST" action="{{ route('study-plans.complete', ['id' => $planId]) }}" x-on:submit.prevent="completeWithGuard($event)">
                                                    @csrf
                                                    <x-ui.honeypot />
                                                    <x-ui.button type="submit" variant="primary">
                                                        <x-ui.icon name="check" :size="16" />
                                                        Completa documento
                                                    </x-ui.button>
                                                </form>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="item.kind === 'pdf' && !doc">
                                    <x-ui.empty title="Documento non disponibile" />
                                </template>
                            </div>
                        </template>

                        <template x-if="progress && !item">
                            <x-ui.empty title="Nessun contenuto disponibile" />
                        </template>
                    </section>
                </div>
            </div>
        </template>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappPlanPlayer', ({ planId }) => ({
        planId,
        selected: null,
        get plan() {
            return this.$store.recapp.state.plans.find((x) => x.id === this.planId && !x.draft) || null;
        },
        get pKey() {
            const me = this.$store.recapp.me;
            return me && this.plan ? this.$store.recapp.progressKey(me.id, this.plan.id) : '';
        },
        get progress() {
            return this.pKey ? this.$store.recapp.state.progress[this.pKey] || null : null;
        },
        get value() {
            return this.$store.recapp.percent(this.plan, this.progress);
        },
        get counts() {
            return this.$store.recapp.planCounts(this.plan);
        },
        isDone(itemId) {
            return !!this.progress?.done?.includes(itemId);
        },
        isAvailable(index) {
            if (!this.progress || !this.plan || index < 0) return false;
            return this.plan.items.slice(0, index).every((i) => this.progress.done.includes(i.id));
        },
        get currentIndex() {
            if (!this.plan) return -1;
            const first = this.plan.items.find((i) => !this.progress?.done?.includes(i.id));
            const targetId = this.selected || this.progress?.current || first?.id || this.plan.items[0]?.id;
            const requested = this.plan.items.findIndex((i) => i.id === targetId);
            if (requested >= 0 && this.isAvailable(requested)) return requested;
            return this.plan.items.findIndex((i) => i.id === first?.id);
        },
        get item() {
            return this.plan?.items[this.currentIndex] || null;
        },
        get doc() {
            if (this.item?.kind !== 'pdf') return null;
            return this.$store.recapp.state.materials.find((m) => m.id === this.item.material) || null;
        },
        get nextItem() {
            if (!this.progress || !this.item || !this.isDone(this.item.id)) return null;
            const candidate = this.plan?.items[this.currentIndex + 1];
            return candidate && this.isAvailable(this.currentIndex + 1) ? candidate : null;
        },
        isCurrent(itemId) {
            return !!this.progress && this.item?.id === itemId;
        },
        itemLabel(i) {
            if (i.kind === 'pdf') {
                return this.$store.recapp.state.materials.find((m) => m.id === i.material)?.title || 'Documento non disponibile';
            }
            return i.title;
        },
        startPlan() {
            if (!this.plan || !this.plan.items.length) return;
            const key = this.pKey;
            this.$store.recapp.mutate((s) =>
                s.progress[key]
                    ? s
                    : { ...s, progress: { ...s.progress, [key]: { done: [], current: this.plan.items[0]?.id, date: new Date().toISOString() } } }
            );
            this.$store.recapp.toast('Hai iniziato a seguire il piano.');
        },
        selectItem(itemId) {
            this.selected = itemId;
            const key = this.pKey;
            this.$store.recapp.mutate((s) =>
                s.progress[key]
                    ? { ...s, progress: { ...s.progress, [key]: { ...s.progress[key], current: itemId, date: new Date().toISOString() } } }
                    : s
            );
        },
        completeWithGuard(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.$store.recapp.toast(check.message);
                return;
            }
            this.finishItem();
        },
        finishItem() {
            const me = this.$store.recapp.me;
            if (!me || !this.item || !this.progress || this.isDone(this.item.id)) return;
            const wasLast = this.progress.done.length + 1 === this.plan.items.length;
            const pts = this.item.kind === 'pdf' ? 10 : 20;
            this.selected = this.item.id;
            this.$store.recapp.completeItem(me.id, this.plan, this.item.id);
            this.$store.recapp.toast(
                wasLast
                    ? 'Piano completato! Hai guadagnato 100 punti bonus.'
                    : `Contenuto completato · +${pts} punti`
            );
        },
    }));
});
@endscript
