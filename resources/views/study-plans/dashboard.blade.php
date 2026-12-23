@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6 lg:space-y-[25px]" x-data="recappDashboard()">
        <div class="relative isolate overflow-hidden rounded-[22px] border border-[#dedafb] bg-[#eeecff] px-5 py-6 sm:px-8 lg:px-9 lg:py-[27px]">
            <x-ui.study-art />
            <div class="relative max-w-[60ch] sm:max-w-[57%]">
                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-[#dcd5fc] bg-white/85 px-3 py-1 text-xs font-extrabold tracking-[.09em] text-brand uppercase">
                    <x-ui.icon name="sparkles" :size="13" />
                    Il tuo spazio di studio
                </div>
                <h1 class="font-display text-[clamp(2rem,4vw,3rem)] leading-[1.08] font-extrabold tracking-[-.06em]" x-text="`Ciao, ${$store.recapp.me?.first || ''}!`"></h1>
                <p class="mt-2.5 text-[15px] text-[#454665]">Pronta per un’altra giornata di studio?</p>
                <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 font-bold text-[#494177]">
                    <span class="flex items-center gap-2">
                        <x-ui.icon name="graduation-cap" :size="19" />
                        <span x-text="$store.recapp.universityName($store.recapp.me?.university)"></span>
                    </span>
                    <span class="hidden h-4 w-px bg-[#c7bfeb] xl:block"></span>
                    <span class="flex items-center gap-2">
                        <x-ui.icon name="book-open" :size="16" />
                        <span x-text="$store.recapp.me?.degree || ''"></span>
                    </span>
                    <span class="flex items-center gap-2">
                        <x-ui.icon name="calendar-days" :size="16" />
                        <span x-text="$store.recapp.yearLabel($store.recapp.me)"></span>
                    </span>
                </div>
            </div>
        </div>

        <section aria-label="Statistiche personali" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5 xl:gap-4">
            <a href="{{ route('identity.profile') }}" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#eeebff] text-[#4e3cc0]"><x-ui.icon name="zap" :size="20" :stroke-width="1.9" /></span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight" x-text="stats.points.toLocaleString('it-IT')"></p>
                    <p class="mt-1.5 leading-tight text-muted">Punti totali</p>
                </div>
            </a>
            <a href="{{ route('identity.profile') }}" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#e8f1ff] text-[#2459a6]"><x-ui.icon name="file-text" :size="20" :stroke-width="1.9" /></span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight" x-text="stats.pdf"></p>
                    <p class="mt-1.5 leading-tight text-muted">PDF completati</p>
                </div>
            </a>
            <a href="{{ route('identity.profile') }}" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#dff6ef] text-[#146b56]"><x-ui.icon name="circle-help" :size="20" :stroke-width="1.9" /></span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight" x-text="stats.quiz"></p>
                    <p class="mt-1.5 leading-tight text-muted">Quiz superati</p>
                </div>
            </a>
            <a href="#continua-a-studiare" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#fde9f3] text-[#9b3967]"><x-ui.icon name="layers-3" :size="20" :stroke-width="1.9" /></span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight" x-text="myPlans.length"></p>
                    <p class="mt-1.5 leading-tight text-muted">Piani seguiti</p>
                </div>
            </a>
            <a href="{{ route('gamification.leaderboard') }}" class="relative flex min-w-0 flex-col gap-3 rounded-2xl border border-line bg-white p-4 hover:border-[#afa6fa] min-[1350px]:flex-row min-[1350px]:items-center">
                <span class="grid size-[42px] shrink-0 place-items-center rounded-xl bg-[#fff0db] text-[#8e4c13]"><x-ui.icon name="trophy" :size="20" :stroke-width="1.9" /></span>
                <div>
                    <p class="font-display text-[24px] leading-none font-extrabold tracking-tight" x-text="`#${position + 1}`"></p>
                    <p class="mt-1.5 leading-tight text-muted">In classifica</p>
                </div>
            </a>
        </section>

        <div class="grid items-start gap-6 min-[1110px]:grid-cols-[minmax(0,1.9fr)_minmax(290px,1fr)]">
            <div class="space-y-5">
                <section id="continua-a-studiare" class="scroll-mt-24">
                    <x-ui.section-title title="Continua a studiare" :to="route('materials.subjects')" link="Esplora le materie" />
                    <template x-if="inProgress.length">
                        <div class="grid gap-3">
                            <template x-for="p in inProgress.slice(0, 2)" :key="p.id">
                                <article class="min-w-0 rounded-2xl border border-line bg-white p-4 sm:px-[18px]">
                                    <div class="flex flex-wrap items-start gap-3 sm:flex-nowrap">
                                        <span class="grid size-11 shrink-0 place-items-center rounded-xl" :class="$store.recapp.toneClass($store.recapp.subjectOf(p.subject)?.color || 'violet')">
                                            <template x-if="$store.recapp.subjectOf(p.subject)?.icon === 'sigma'"><x-ui.icon name="sigma" :size="21" /></template>
                                            <template x-if="$store.recapp.subjectOf(p.subject)?.icon === 'code'"><x-ui.icon name="code-xml" :size="21" /></template>
                                            <template x-if="$store.recapp.subjectOf(p.subject)?.icon === 'atom'"><x-ui.icon name="atom" :size="21" /></template>
                                            <template x-if="$store.recapp.subjectOf(p.subject)?.icon === 'shapes'"><x-ui.icon name="shapes" :size="21" /></template>
                                            <template x-if="$store.recapp.subjectOf(p.subject)?.icon === 'layers'"><x-ui.icon name="layers-3" :size="21" /></template>
                                            <template x-if="$store.recapp.subjectOf(p.subject)?.icon === 'network'"><x-ui.icon name="network" :size="21" /></template>
                                        </span>
                                        <div class="min-w-[160px] flex-1">
                                            <div class="mb-1.5">
                                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold" :class="$store.recapp.toneClass($store.recapp.subjectOf(p.subject)?.color || 'violet')" x-text="$store.recapp.subjectName(p.subject)"></span>
                                            </div>
                                            <h3 class="font-display text-[16px] leading-tight font-extrabold tracking-[-.02em]" x-text="p.title"></h3>
                                            <p class="mt-1.5 text-muted" x-text="`Di ${$store.recapp.fullName($store.recapp.personById(p.author))} · ${$store.recapp.relative($store.recapp.state.progress[$store.recapp.progressKey($store.recapp.me.id, p.id)].date)}`"></p>
                                        </div>
                                        <a :href="`/plans/${p.id}`" class="flex min-h-11 items-center gap-2 rounded-xl bg-[#eeecff] px-3.5 font-bold text-brand hover:bg-[#e2ddff] sm:self-center">
                                            Continua
                                            <x-ui.icon name="arrow-right" :size="16" />
                                        </a>
                                    </div>
                                    <div class="mt-3 flex items-center gap-3">
                                        <div class="flex-1">
                                            <x-ui.progress-bar expr="$store.recapp.percent(p, $store.recapp.state.progress[$store.recapp.progressKey($store.recapp.me.id, p.id)])" />
                                        </div>
                                        <span class="min-w-9 text-right font-bold text-brand" x-text="`${$store.recapp.percent(p, $store.recapp.state.progress[$store.recapp.progressKey($store.recapp.me.id, p.id)])}%`"></span>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </template>
                    <template x-if="!inProgress.length">
                        <x-ui.empty title="Inizia un piano di studio" description="Esplora i percorsi disponibili nelle tue materie.">
                            <x-slot:action>
                                <x-ui.button variant="primary" :href="route('materials.subjects')">Esplora le materie</x-ui.button>
                            </x-slot:action>
                        </x-ui.empty>
                    </template>
                </section>

                <section>
                    <x-ui.section-title title="Le mie materie" :to="route('materials.subjects')" link="Tutte le materie" />
                    <div class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                        <template x-for="s in mySubjects.slice(0, 3)" :key="s.id">
                            <x-recapp.subject-card subject-expr="s" />
                        </template>
                    </div>
                </section>
            </div>

            <section>
                <x-ui.section-title title="Attività recenti" />
                <x-ui.panel class="px-4 pt-1 pb-2 sm:px-5">
                    <x-recapp.activity-list items-expr="recent" />
                    <a href="{{ route('identity.profile') }}" class="flex min-h-11 items-center justify-center gap-2 border-t border-line font-bold text-brand hover:underline">
                        Tutta l’attività
                        <x-ui.icon name="arrow-right" :size="16" />
                    </a>
                </x-ui.panel>
            </section>
        </div>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappDashboard', () => ({
        get rank() {
            return this.$store.recapp.ranking();
        },
        get position() {
            const me = this.$store.recapp.me;
            const idx = this.rank.findIndex((x) => x.p.id === me?.id);
            return idx >= 0 ? idx : 0;
        },
        get stats() {
            return this.rank[this.position] || { points: 0, pdf: 0, quiz: 0 };
        },
        get myPlans() {
            const store = this.$store.recapp;
            const me = store.me;
            if (!me) return [];
            return store.state.plans.filter((p) => store.state.progress[store.progressKey(me.id, p.id)] && !p.draft);
        },
        get inProgress() {
            const store = this.$store.recapp;
            const me = store.me;
            if (!me) return [];
            return this.myPlans
                .filter((p) => store.percent(p, store.state.progress[store.progressKey(me.id, p.id)]) < 100)
                .sort((a, b) => store.state.progress[store.progressKey(me.id, b.id)].date.localeCompare(store.state.progress[store.progressKey(me.id, a.id)].date));
        },
        get mySubjects() {
            const store = this.$store.recapp;
            const me = store.me;
            if (!me) return [];
            const degIdx = store.degrees.indexOf(me.degree);
            const pinned = (id) => store.isPinned(me.id, id);
            return store.subjects
                .filter((s) => pinned(s.id) || s.degrees.includes(degIdx))
                .sort((a, b) => Number(pinned(b.id)) - Number(pinned(a.id)));
        },
        get recent() {
            const me = this.$store.recapp.me;
            if (!me) return [];
            return this.$store.recapp.state.entries
                .filter((e) => e.person === me.id && !e.key.startsWith('history-'))
                .sort((a, b) => b.date.localeCompare(a.date))
                .slice(0, 4);
        },
    }));
});
@endscript
