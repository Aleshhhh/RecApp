<div
    x-data="{
        open: false,
        mission: null,
        guide: null,
        subject: null,
        planId: null,
        selected: '',
        section: 'plans',
        period: 'settimanale',
        compact: false,
        title: 'Come organizzate il ripasso?',
        error: '',
        demoBody: 'Ciao! Questo è un messaggio di prova della guida RECAPP. Quale argomento della materia consigliereste di ripassare per primo?',
        subjectSections: [
            ['plans', 'Piani di studio', '📚'],
            ['materials', 'Materiale didattico', '📎'],
            ['community', 'Community', '💬'],
        ],
        periods: [
            ['settimanale', 'Settimanale'],
            ['mensile', 'Mensile'],
            ['generale', 'Generale'],
        ],
        init() {
            const store = this.$store.recapp;
            const me = store.me;
            if (!me) return;
            const h = window.RecAppHelpers;
            const current = h.getMission(window.location.pathname, new URLSearchParams(window.location.search), store.state, me);
            if (!current) return;
            const key = h.missionKeyFor(me.id, current.mission);
            if (store.state.preferences[key]) return;
            this.mission = current.mission;
            this.guide = h.guides[current.mission];
            this.subject = current.subject || null;
            this.planId = current.planId || null;
            this.compact = store.state.compact;
            const choices = this.choices;
            this.selected = current.subject?.id || choices[0]?.id || '';
            this.open = true;
            this.$nextTick(() => {
                if (this.$refs.dialog && !this.$refs.dialog.open) {
                    this.$refs.dialog.showModal();
                }
            });
        },
        get choices() {
            const store = this.$store.recapp;
            const me = store.me;
            if (!me) return store.subjects;
            const degIdx = store.degrees.indexOf(me.degree);
            const list = store.subjects.filter(s => s.degrees.includes(degIdx) || store.isPinned(me.id, s.id));
            return list.length ? list : store.subjects;
        },
        get scoped() {
            return this.subject || this.choices[0];
        },
        get activeSubject() {
            if (this.mission === 'materials') {
                return this.$store.recapp.subjectOf(this.selected) || this.scoped;
            }
            return this.scoped;
        },
        get seedMaterial() {
            const s = this.activeSubject;
            if (!s) return null;
            const mats = this.$store.recapp.state.materials;
            return mats.find(m => m.subject === s.id && !m.data && !m.id.startsWith('guida-')) || mats.find(m => m.subject === s.id) || null;
        },
        get existingMaterial() {
            const me = this.$store.recapp.me;
            const s = this.activeSubject;
            if (!me || !s) return null;
            const id = window.RecAppHelpers.demoGuideId(me.id, 'pdf', s.id);
            return this.$store.recapp.state.materials.find(m => m.id === id) || null;
        },
        get existingThread() {
            const me = this.$store.recapp.me;
            const s = this.scoped;
            if (!me || !s) return null;
            const id = window.RecAppHelpers.demoGuideId(me.id, 'thread', s.id);
            return this.$store.recapp.state.threads.find(t => t.id === id) || null;
        },
        get following() {
            const me = this.$store.recapp.me;
            if (!me || !this.planId) return false;
            return !!this.$store.recapp.state.progress[this.$store.recapp.progressKey(me.id, this.planId)];
        },
        get completedCount() {
            const me = this.$store.recapp.me;
            if (!me) return 0;
            const h = window.RecAppHelpers;
            return Object.keys(h.guides).filter(k => this.$store.recapp.state.preferences[h.missionKeyFor(me.id, k)]).length;
        },
        get totalCount() {
            return Object.keys(window.RecAppHelpers.guides).length;
        },
        get actionLabel() {
            if (!this.guide) return '';
            if (this.mission === 'player' && this.following) return 'Riprendi il percorso';
            if (this.mission === 'materials' && this.existingMaterial) return 'Mostra il PDF di prova';
            if (this.mission === 'community' && this.existingThread) return 'Apri la discussione di prova';
            return this.guide.action;
        },
        get demoSteps() {
            if (this.mission === 'player') return ['PDF', 'Quiz', 'Progresso'];
            if (this.mission === 'profile') return ['Attività', 'Punti', 'Livello'];
            if (this.mission === 'threadEditor') return ['Titolo', 'Cerca simili', 'Pubblica'];
            if (this.mission === 'thread') return ['Leggi', 'Rispondi', 'Confrontati'];
            return ['Materia', 'Materiali', 'Studio'];
        },
        submit(e) {
            const check = window.RecAppSecurity.guardForm(e.target);
            if (!check.ok) {
                this.error = check.message;
                return;
            }
            const store = this.$store.recapp;
            const me = store.me;
            const h = window.RecAppHelpers;
            if (!me || !this.mission) return;
            const date = new Date().toISOString();
            let to = null;
            let message = '';
            let transform = (s) => s;

            if (this.mission === 'dashboard') to = '/subjects';
            if (this.mission === 'subjects') {
                if (!store.subjectOf(this.selected)) return;
                transform = (s) => ({ ...s, preferences: { ...s.preferences, [store.pinKey(me.id, this.selected)]: true } });
                to = `/subjects/${this.selected}`;
                message = 'Materia aggiunta alle preferite.';
            }
            if (this.mission === 'subject') {
                to = `/subjects/${this.scoped.id}/${this.section}`;
            }
            if (this.mission === 'plans') {
                to = `/plans/create?subject=${this.scoped.id}`;
            }
            if (this.mission === 'materials') {
                const s = this.activeSubject;
                const id = h.demoGuideId(me.id, 'pdf', s.id);
                const seed = this.seedMaterial;
                if (!this.existingMaterial && seed) {
                    const mat = { ...seed, id, author: me.id, date, title: `PDF di prova · ${seed.title}`, description: `Copia dimostrativa aggiunta durante il primo accesso a ${s.name}.` };
                    transform = (st) => st.materials.some(m => m.id === id) ? st : store.addMaterialInState(st, mat);
                    message = 'PDF di prova aggiunto ai tuoi materiali.';
                }
                if (this.existingMaterial || seed) {
                    to = `${window.location.pathname}?document=${encodeURIComponent(id)}`;
                }
            }
            if (this.mission === 'community') {
                const s = this.scoped;
                const id = h.demoGuideId(me.id, 'thread', s.id);
                const cleanTitle = window.RecAppSecurity.sanitizeText(this.title).trim();
                if (!this.existingThread && cleanTitle.length < 5) {
                    this.error = 'Inserisci un titolo di almeno 5 caratteri.';
                    return;
                }
                if (!this.existingThread) {
                    transform = (st) => st.threads.some(t => t.id === id) ? st : { ...st, threads: [{ id, author: me.id, subject: s.id, title: cleanTitle, text: this.demoBody, date, tags: ['Prova'], views: 0, replies: [] }, ...st.threads] };
                    message = 'Discussione di prova pubblicata.';
                }
                to = `/threads/${id}`;
            }
            if (this.mission === 'leaderboard') {
                to = `${window.location.pathname}?periodo=${this.period}`;
            }
            if (this.mission === 'profile') {
                to = '/profile?scheda=punti';
            }
            if (this.mission === 'settings') {
                transform = (st) => ({ ...st, compact: this.compact });
                message = 'Preferenza salvata.';
            }
            if (this.mission === 'player' && this.planId) {
                const key = store.progressKey(me.id, this.planId);
                transform = (st) => st.progress[key] || !st.plans.find(p => p.id === this.planId)?.items.length ? st : { ...st, progress: { ...st.progress, [key]: { done: [], date } } };
                if (!this.following) message = 'Piano aggiunto ai percorsi che segui.';
            }

            store.mutate((st) => {
                const next = transform(st);
                return { ...next, preferences: { ...next.preferences, [h.missionKeyFor(me.id, this.mission)]: true } };
            });

            if (message) store.toast(message);
            if (this.$refs.dialog?.open) this.$refs.dialog.close();
            this.open = false;
            if (to) window.location.href = to;
        }
    }"
>
    <template x-if="open && guide">
        <dialog
            x-ref="dialog"
            data-onboarding
            aria-labelledby="onboarding-heading"
            aria-describedby="onboarding-details"
            x-on:cancel.prevent
            class="m-auto max-h-[calc(100dvh-1.5rem)] w-[min(94vw,530px)] overflow-auto overscroll-contain rounded-[26px] border border-white bg-white p-0 text-ink shadow-[0_26px_100px_#1f185750] backdrop:bg-[#211944]/65 backdrop:backdrop-blur-[3px] motion-safe:animate-[recapp-guide-enter_.36s_ease-out_both]"
        >
            <div class="relative isolate grid justify-items-center overflow-hidden border-b border-[#e1dcff] bg-[#eeebff] px-5 pt-4 pb-5">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(circle_at_50%_100%,#d9d0ff,transparent_70%)]"></div>
                <div class="flex w-full flex-wrap items-center justify-between gap-2">
                    <x-ui.pill>
                        <x-ui.icon name="sparkles" :size="13" />
                        Primo accesso
                    </x-ui.pill>
                    <span class="font-bold text-brand" x-text="guide.area"></span>
                </div>
                <div aria-hidden="true" class="relative mt-3 grid size-24 place-items-center">
                    <span class="absolute inset-1 rounded-[24px] border border-[#b9aef2] motion-safe:animate-[recapp-guide-orbit_2.7s_ease-in-out_2]"></span>
                    <span class="relative grid size-[76px] place-items-center rounded-[21px] border border-white bg-white text-[39px] shadow-[0_8px_20px_#44369924] motion-safe:animate-[recapp-guide-float_2.7s_ease-in-out_2]" x-text="guide.emoji"></span>
                    <span class="absolute -top-1 -right-2 text-brand"><x-ui.icon name="sparkles" :size="20" /></span>
                    <span class="absolute -bottom-0.5 -left-2 size-2 rounded-full bg-[#7562e8]"></span>
                </div>
                <h2 id="onboarding-heading" class="mt-2 text-center font-display text-[clamp(1.4rem,4.8vw,1.75rem)] leading-tight font-extrabold tracking-[-.04em]" x-text="guide.title"></h2>
                <p id="onboarding-details" class="mt-2 max-w-[41ch] text-center leading-relaxed text-muted" x-text="guide.description"></p>
            </div>

            <form x-on:submit.prevent="submit($event)" class="grid gap-4 p-4 sm:p-6">
                @csrf
                <x-ui.honeypot />
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                    <span class="inline-flex items-center gap-2 font-extrabold">
                        <span class="grid size-7 place-items-center rounded-full bg-[#eeebff] text-brand">
                            <x-ui.icon name="lock-keyhole" :size="14" />
                        </span>
                        Missione guidata
                    </span>
                    <span class="text-muted" x-text="`${completedCount}/${totalCount} completate`"></span>
                </div>

                <template x-if="mission === 'subjects'">
                    <x-ui.label title="La mia prima materia">
                        <x-ui.select x-model="selected">
                            <template x-for="s in choices" :key="s.id">
                                <option :value="s.id" x-text="s.name"></option>
                            </template>
                        </x-ui.select>
                    </x-ui.label>
                </template>

                <template x-if="mission === 'subject'">
                    <div role="group" aria-label="Scheda da esplorare" class="grid gap-2 sm:grid-cols-3">
                        <template x-for="[val, label, emoji] in subjectSections" :key="val">
                            <button
                                type="button"
                                :aria-pressed="(val === section).toString()"
                                :class="val === section ? '!border-brand !bg-[#eeebff] !text-brand' : ''"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
                                x-on:click="section = val"
                            >
                                <span aria-hidden="true" x-text="emoji"></span>
                                <span x-text="label"></span>
                            </button>
                        </template>
                    </div>
                </template>

                <template x-if="mission === 'materials'">
                    <div class="grid gap-3">
                        <template x-if="window.location.pathname === '/materials'">
                            <x-ui.label title="Materia del PDF di prova">
                                <x-ui.select x-model="selected">
                                    <template x-for="s in $store.recapp.subjects" :key="s.id">
                                        <option :value="s.id" x-text="s.name"></option>
                                    </template>
                                </x-ui.select>
                            </x-ui.label>
                        </template>
                        <div class="flex items-start gap-3 rounded-xl border border-line bg-surface p-3">
                            <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-lg bg-white text-xl">📄</span>
                            <div class="min-w-0">
                                <p class="font-bold break-words" x-text="existingMaterial?.title || seedMaterial?.title || 'Nessuna dispensa dimostrativa'"></p>
                                <p class="mt-0.5 text-muted" x-text="activeSubject?.name || ''"></p>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="mission === 'plans'">
                    <div class="flex items-start gap-3 rounded-xl border border-line bg-surface p-3">
                        <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-lg bg-white text-xl">🗂️</span>
                        <div class="min-w-0">
                            <p class="font-bold break-words">Il percorso nell’editor</p>
                            <p class="mt-0.5 text-muted">2 dispense → 2 quiz → riordino → pubblicazione</p>
                        </div>
                    </div>
                </template>

                <template x-if="mission === 'community'">
                    <div class="grid gap-3">
                        <template x-if="!existingThread">
                            <x-ui.label title="Titolo della discussione di prova">
                                <x-ui.input required minlength="5" maxlength="120" x-model="title" />
                            </x-ui.label>
                        </template>
                        <div class="flex items-start gap-3 rounded-xl border border-line bg-surface p-3">
                            <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-lg bg-white text-xl">💬</span>
                            <div class="min-w-0">
                                <p class="font-bold break-words" x-text="existingThread?.title || 'Messaggio di esempio'"></p>
                                <p class="mt-0.5 text-muted" x-text="existingThread ? 'Già pubblicato nella tua demo.' : demoBody"></p>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="mission === 'leaderboard'">
                    <x-ui.label title="Periodo della classifica">
                        <x-ui.select x-model="period">
                            <template x-for="[v, label] in periods" :key="v">
                                <option :value="v" x-text="label"></option>
                            </template>
                        </x-ui.select>
                    </x-ui.label>
                </template>

                <template x-if="mission === 'settings'">
                    <x-ui.label title="Barra laterale su desktop">
                        <x-ui.select x-on:change="compact = ($event.target.value === 'compact')" x-bind:value="compact ? 'compact' : 'extended'">
                            <option value="extended">Estesa</option>
                            <option value="compact">Compatta</option>
                        </x-ui.select>
                    </x-ui.label>
                </template>

                <template x-if="!['subjects','subject','materials','plans','community','leaderboard','settings'].includes(mission)">
                    <div class="flex flex-wrap items-center justify-center gap-2 rounded-xl border border-line bg-white px-2 py-3">
                        <template x-for="(s, i) in demoSteps" :key="s">
                            <div class="flex items-center gap-2">
                                <template x-if="i > 0">
                                    <x-ui.icon name="chevron-right" :size="14" class="text-muted" />
                                </template>
                                <span class="rounded-lg bg-[#eeebff] px-2 py-1.5 font-bold text-brand" x-text="s"></span>
                            </div>
                        </template>
                    </div>
                </template>

                <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

                <x-ui.button type="submit" variant="primary" class="w-full">
                    <span x-text="actionLabel"></span>
                    <x-ui.icon name="arrow-right" :size="17" class="shrink-0" />
                </x-ui.button>

                <p class="flex items-start justify-center gap-1.5 text-center text-muted">
                    <x-ui.icon name="check" :size="15" class="mt-0.5 shrink-0 text-brand" />
                    Completa la missione per sbloccare questa schermata.
                </p>
            </form>
        </dialog>
    </template>
</div>
