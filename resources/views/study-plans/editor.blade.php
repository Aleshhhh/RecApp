@extends('layouts.app')

@section('title', 'Editor del piano di studio')

@section('content')
    <div x-data="recappPlanEditor()">
        <template x-if="blockedReason === 'edit'">
            <x-ui.empty title="Piano non modificabile">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Torna alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        </template>

        <template x-if="blockedReason === 'subject'">
            <x-ui.empty title="Scegli una materia" description="Apri la scheda Piani di studio della materia per creare un piano.">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Vai alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        </template>

        <template x-if="!blockedReason && plan">
            <div>
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="mb-2 font-bold text-brand" x-text="$store.recapp.subjectName(plan.subject)"></p>
                        <h1 class="font-display text-3xl font-extrabold tracking-[-.045em] md:text-4xl" x-text="existing ? 'Modifica piano di studio' : 'Crea un piano di studio'"></h1>
                        <p class="mt-2 max-w-3xl text-muted">Organizza dispense e quiz della materia in un percorso che altri studenti possano seguire.</p>
                    </div>
                </div>

                <div class="mb-4 flex flex-wrap gap-2" aria-label="Passaggi dell’editor">
                    <template x-for="(label, i) in stages" :key="label">
                        <button
                            type="button"
                            x-bind:disabled="i > furthest || (guided && firstBlocked >= 0 && i > firstBlocked)"
                            :aria-current="step === i ? 'step' : undefined"
                            :class="step === i
                                ? 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-[#3930ae] disabled:opacity-60'
                                : 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand disabled:opacity-60'"
                            x-on:click="go(i)"
                            x-text="`${i + 1}. ${label}`"
                        ></button>
                    </template>
                </div>

                <form method="POST" action="{{ route('study-plans.store') }}" x-on:submit.prevent="next($event)" class="grid gap-4 rounded-2xl border border-line bg-white p-4 sm:p-6">
                    @csrf
                    <x-ui.honeypot />

                    <h2 x-ref="stepHeading" tabindex="-1" class="scroll-mt-24 font-display text-xl font-extrabold" x-text="stages[step]"></h2>

                    <template x-if="guided">
                        <x-recapp.plan-guide />
                    </template>

                    <template x-if="guided && step === 0 && !plan.title && !plan.description">
                        <x-ui.button type="button" variant="secondary" class="justify-self-start" x-on:click="fillExample()">
                            Compila con un esempio
                        </x-ui.button>
                    </template>

                    <template x-if="step === 0">
                        <div class="grid gap-4">
                            <x-ui.label title="Titolo">
                                <x-ui.input name="title" maxlength="110" required x-model="plan.title" />
                            </x-ui.label>
                            <x-ui.label title="Descrizione">
                                <x-ui.textarea name="description" maxlength="800" required rows="3" x-model="plan.description"></x-ui.textarea>
                            </x-ui.label>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <x-ui.label title="Difficoltà">
                                    <x-ui.select name="difficulty" x-model="plan.difficulty">
                                        <option value="Base">Base</option>
                                        <option value="Intermedio">Intermedio</option>
                                        <option value="Avanzato">Avanzato</option>
                                    </x-ui.select>
                                </x-ui.label>
                                <x-ui.label title="Durata stimata (min)">
                                    <x-ui.input :safe="false" name="minutes" required type="number" min="1" max="3000" x-model.number="plan.minutes" />
                                </x-ui.label>
                            </div>
                            <x-ui.label title="Copertina facoltativa (max 1 MB)">
                                <x-ui.input :safe="false" name="cover" type="file" accept=".png,.jpg,.jpeg,.gif,.webp" x-on:change="handleCover($event)" />
                            </x-ui.label>
                            <p x-show="coverError" x-cloak role="alert" class="text-red-800" x-text="coverError"></p>
                            <template x-if="plan.cover">
                                <x-ui.button type="button" variant="secondary" class="justify-self-start" x-on:click="plan.cover = undefined">
                                    Rimuovi copertina
                                </x-ui.button>
                            </template>
                        </div>
                    </template>

                    <template x-if="step === 1">
                        <div class="grid gap-4">
                            <template x-if="guided && counts.pdf < 2 && availableFiles.length > 0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-muted">PDF suggeriti:</span>
                                    <template x-for="m in availableFiles.slice(0, 2)" :key="m.id">
                                        <button
                                            type="button"
                                            :aria-pressed="(selectedPdf === m.id).toString()"
                                            :class="selectedPdf === m.id ? '!border-brand !bg-[#eeebff] !text-brand' : ''"
                                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand hover:text-brand"
                                            x-on:click="selectedPdf = m.id"
                                            x-text="m.title"
                                        ></button>
                                    </template>
                                </div>
                            </template>
                            <div class="flex flex-wrap items-end gap-2">
                                <div class="min-w-48 flex-1">
                                    <x-ui.label title="Seleziona dall’archivio">
                                        <x-ui.select x-model="selectedPdf">
                                            <option value="">Scegli un PDF</option>
                                            <template x-for="m in availableFiles" :key="m.id">
                                                <option :value="m.id" x-text="m.title"></option>
                                            </template>
                                        </x-ui.select>
                                    </x-ui.label>
                                </div>
                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    x-bind:class="guided && selectedPdf ? '!bg-brand !text-white !border-brand hover:!bg-[#3930ae]' : ''"
                                    x-bind:disabled="!selectedPdf"
                                    x-on:click="addPdf(selectedPdf)"
                                >
                                    <x-ui.icon name="plus" :size="16" />
                                    Aggiungi PDF
                                </x-ui.button>
                                <x-ui.button type="button" variant="secondary" x-on:click="uploadOpen = true">
                                    <x-ui.icon name="upload" :size="16" />
                                    Carica nuovo PDF
                                </x-ui.button>
                            </div>

                            <template x-if="pdfItems.length">
                                <ol class="grid gap-2">
                                    <template x-for="(item, i) in pdfItems" :key="item.id">
                                        <li
                                            draggable="true"
                                            x-on:dragstart="onDragStart($event, item.id)"
                                            x-on:dragend="dragging = null"
                                            x-on:dragover.prevent
                                            x-on:drop.prevent="onDrop($event, item.id)"
                                            class="flex cursor-grab flex-wrap items-center gap-2 rounded-2xl border border-line bg-white p-2.5"
                                            :class="dragging === item.id ? '!border-brand !bg-[#f6f3ff]' : ''"
                                        >
                                            <x-ui.icon name="grip-vertical" :size="18" class="text-muted" />
                                            <x-ui.pill tone="blue">PDF</x-ui.pill>
                                            <span class="min-w-0 flex-1 font-bold break-words" x-text="`${i + 1}. ${itemName(item)}`"></span>
                                            <div class="flex gap-1">
                                                <x-ui.button type="button" variant="secondary" x-bind:disabled="i === 0" :aria-label="'Sposta su'" x-on:click="move(item.id, pdfItems[i - 1].id)">
                                                    <x-ui.icon name="arrow-up" :size="16" />
                                                </x-ui.button>
                                                <x-ui.button type="button" variant="secondary" x-bind:disabled="i === pdfItems.length - 1" :aria-label="'Sposta giù'" x-on:click="move(item.id, pdfItems[i + 1].id)">
                                                    <x-ui.icon name="arrow-down" :size="16" />
                                                </x-ui.button>
                                                <x-ui.button type="button" variant="secondary" :aria-label="'Rimuovi'" x-on:click="removeItem(item.id)">
                                                    <x-ui.icon name="trash-2" :size="16" />
                                                </x-ui.button>
                                            </div>
                                        </li>
                                    </template>
                                </ol>
                            </template>
                            <template x-if="!pdfItems.length">
                                <p class="text-muted">Nessun contenuto inserito.</p>
                            </template>
                        </div>
                    </template>

                    <template x-if="step === 2">
                        <div class="grid gap-4">
                            <div class="flex flex-wrap gap-2">
                                <template x-if="guided">
                                    <template x-for="(qt, idx) in modelQuizTitles" :key="qt">
                                        <x-ui.button
                                            type="button"
                                            variant="secondary"
                                            x-bind:disabled="quizItems.some(q => q.id === `${plan.id}:modello-${idx}`)"
                                            x-on:click="addQuiz(idx)"
                                        >
                                            <x-ui.icon name="plus" :size="16" />
                                            <span x-text="quizItems.some(q => q.id === `${plan.id}:modello-${idx}`) ? `${qt} aggiunto` : `Aggiungi ${qt.toLowerCase()} di esempio`"></span>
                                        </x-ui.button>
                                    </template>
                                </template>
                                <x-ui.button type="button" variant="secondary" x-on:click="addQuiz()">
                                    <x-ui.icon name="plus" :size="16" />
                                    <span x-text="guided ? 'Scrivi un quiz da zero' : 'Aggiungi quiz'"></span>
                                </x-ui.button>
                            </div>
                            <template x-if="!guided">
                                <p class="text-muted">Aggiungi quiz intermedi o un quiz finale. Puoi sistemare la loro posizione nel passaggio successivo.</p>
                            </template>

                            <template x-for="quiz in quizItems" :key="quiz.id">
                                <div class="grid gap-4 rounded-2xl border border-line bg-white p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="font-display font-extrabold">Configurazione quiz</h3>
                                        <x-ui.button type="button" variant="secondary" x-on:click="removeItem(quiz.id)">
                                            <x-ui.icon name="trash-2" :size="16" />
                                            Rimuovi quiz
                                        </x-ui.button>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <x-ui.label title="Titolo quiz">
                                            <x-ui.input required x-model="quiz.title" />
                                        </x-ui.label>
                                        <x-ui.label title="Soglia minima (%)">
                                            <x-ui.input :safe="false" type="number" min="1" max="100" required x-model.number="quiz.threshold" />
                                        </x-ui.label>
                                    </div>
                                    <x-ui.label title="Descrizione quiz">
                                        <x-ui.textarea required x-model="quiz.description"></x-ui.textarea>
                                    </x-ui.label>

                                    <template x-for="(q, qi) in quiz.questions" :key="qi">
                                        <fieldset class="grid min-w-0 gap-3 rounded-xl border border-line p-3">
                                            <legend class="px-1 font-bold" x-text="`Domanda ${qi + 1}`"></legend>
                                            <x-ui.label title="Testo della domanda">
                                                <x-ui.input required x-model="q.text" />
                                            </x-ui.label>
                                            <p class="font-bold">Opzioni · seleziona quella corretta</p>
                                            <template x-for="(opt, oi) in q.options" :key="oi">
                                                <div class="flex items-center gap-2">
                                                    <label class="grid size-11 shrink-0 place-items-center">
                                                        <input
                                                            type="radio"
                                                            :name="`correct-${quiz.id}-${qi}`"
                                                            :checked="q.correct === oi"
                                                            :aria-label="`Opzione ${oi + 1} corretta`"
                                                            x-on:change="q.correct = oi"
                                                        >
                                                    </label>
                                                    <x-ui.input :aria-label="'Testo opzione'" required x-model="q.options[oi]" />
                                                    <x-ui.button
                                                        type="button"
                                                        variant="secondary"
                                                        x-bind:disabled="q.options.length <= 2"
                                                        x-on:click="removeOption(q, oi)"
                                                        aria-label="Rimuovi opzione"
                                                    >
                                                        <x-ui.icon name="trash-2" :size="15" />
                                                    </x-ui.button>
                                                </div>
                                            </template>
                                            <x-ui.button
                                                type="button"
                                                variant="secondary"
                                                class="justify-self-start"
                                                x-bind:disabled="q.options.length >= 6"
                                                x-on:click="q.options.push('')"
                                            >
                                                <x-ui.icon name="plus" :size="15" />
                                                Aggiungi opzione
                                            </x-ui.button>
                                            <div class="grid gap-3 sm:grid-cols-[1fr_110px]">
                                                <x-ui.label title="Spiegazione">
                                                    <x-ui.input required x-model="q.explanation" />
                                                </x-ui.label>
                                                <x-ui.label title="Punti">
                                                    <x-ui.input :safe="false" type="number" min="1" max="100" required x-model.number="q.points" />
                                                </x-ui.label>
                                            </div>
                                            <x-ui.button
                                                type="button"
                                                variant="secondary"
                                                class="justify-self-start"
                                                x-bind:disabled="quiz.questions.length <= 1"
                                                x-on:click="quiz.questions.splice(qi, 1)"
                                            >
                                                Rimuovi domanda
                                            </x-ui.button>
                                        </fieldset>
                                    </template>

                                    <x-ui.button type="button" variant="secondary" class="justify-self-start" x-on:click="addQuestion(quiz)">
                                        <x-ui.icon name="plus" :size="16" />
                                        Aggiungi domanda
                                    </x-ui.button>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="step === 3">
                        <div class="grid gap-4">
                            <template x-if="!guided">
                                <p class="text-muted">Trascina i contenuti o usa le frecce per cambiare l’ordine. Ogni contenuto richiede il completamento di quelli precedenti.</p>
                            </template>
                            <template x-if="plan.items.length">
                                <ol class="grid gap-2">
                                    <template x-for="(item, i) in plan.items" :key="item.id">
                                        <li
                                            draggable="true"
                                            x-on:dragstart="onDragStart($event, item.id)"
                                            x-on:dragend="dragging = null"
                                            x-on:dragover.prevent
                                            x-on:drop.prevent="onDrop($event, item.id)"
                                            class="flex cursor-grab flex-wrap items-center gap-2 rounded-2xl border border-line bg-white p-2.5"
                                            :class="(isSuggested(item) || dragging === item.id) ? '!border-brand !bg-[#f6f3ff]' : ''"
                                        >
                                            <x-ui.icon name="grip-vertical" :size="18" class="text-muted" />
                                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold" :class="$store.recapp.toneClass(item.kind === 'pdf' ? 'blue' : 'teal')" x-text="item.kind === 'pdf' ? 'PDF' : 'Quiz'"></span>
                                            <span class="min-w-0 flex-1 font-bold break-words" x-text="`${i + 1}. ${itemName(item)}`"></span>
                                            <template x-if="isSuggested(item)">
                                                <x-ui.pill>Sposta questo quiz</x-ui.pill>
                                            </template>
                                            <div class="flex gap-1">
                                                <x-ui.button
                                                    type="button"
                                                    variant="secondary"
                                                    x-bind:class="isSuggested(item) ? '!text-brand' : ''"
                                                    x-bind:disabled="i === 0"
                                                    x-on:click="move(item.id, plan.items[i - 1].id)"
                                                    aria-label="Sposta su"
                                                >
                                                    <x-ui.icon name="arrow-up" :size="16" />
                                                </x-ui.button>
                                                <x-ui.button
                                                    type="button"
                                                    variant="secondary"
                                                    x-bind:disabled="i === plan.items.length - 1"
                                                    x-on:click="move(item.id, plan.items[i + 1].id)"
                                                    aria-label="Sposta giù"
                                                >
                                                    <x-ui.icon name="arrow-down" :size="16" />
                                                </x-ui.button>
                                            </div>
                                        </li>
                                    </template>
                                </ol>
                            </template>
                            <template x-if="!plan.items.length">
                                <p class="text-muted">Nessun contenuto inserito.</p>
                            </template>
                        </div>
                    </template>

                    <template x-if="step === 4">
                        <div class="grid gap-4">
                            <div class="rounded-xl bg-surface p-4">
                                <h3 class="font-display text-lg font-extrabold" x-text="plan.title"></h3>
                                <p class="mt-1 text-muted" x-text="plan.description"></p>
                                <p class="mt-2 font-bold" x-text="`${$store.recapp.subjectName(plan.subject)} · ${plan.difficulty} · ${plan.minutes} min · ${counts.pdf} PDF · ${counts.quiz} quiz`"></p>
                            </div>
                            <ol class="grid gap-2">
                                <template x-for="(item, i) in plan.items" :key="item.id">
                                    <li class="flex flex-wrap items-center gap-2 rounded-2xl border border-line bg-white p-2.5">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold" :class="$store.recapp.toneClass(item.kind === 'pdf' ? 'blue' : 'teal')" x-text="item.kind === 'pdf' ? 'PDF' : 'Quiz'"></span>
                                        <span class="min-w-0 flex-1 font-bold break-words" x-text="`${i + 1}. ${itemName(item)}`"></span>
                                    </li>
                                </template>
                            </ol>
                        </div>
                    </template>

                    <p x-show="error" x-cloak role="alert" class="text-red-800" x-text="error"></p>

                    <div class="flex flex-wrap gap-2 border-t border-line pt-4">
                        <template x-if="step > 0">
                            <x-ui.button type="button" variant="secondary" x-on:click="go(step - 1)">Indietro</x-ui.button>
                        </template>
                        <template x-if="!existing || existing.draft">
                            <x-ui.button type="button" variant="secondary" x-on:click="save(true)">Salva come bozza</x-ui.button>
                        </template>
                        <x-ui.button
                            type="submit"
                            variant="primary"
                            x-bind:disabled="guided && (step === 4 ? firstBlocked >= 0 : !validStages[step])"
                        >
                            <span x-text="step === 4 ? (existing && !existing.draft ? 'Pubblica modifiche' : 'Pubblica piano') : (guided ? guideNext[step] : 'Continua')"></span>
                        </x-ui.button>
                    </div>
                </form>

                <x-ui.modal title="Carica un nuovo PDF" open-expr="uploadOpen" close-expr="uploadOpen = false">
                    <form
                        x-data="{ uErr: '', uBusy: false }"
                        x-on:submit.prevent="
                            (async () => {
                                const check = window.RecAppSecurity.guardForm($el);
                                if (!check.ok) { uErr = check.message; return; }
                                const store = $store.recapp;
                                const me = store.me;
                                if (!me) return;
                                uErr = '';
                                uBusy = true;
                                const data = new FormData($el);
                                try {
                                    const file = data.get('file');
                                    if (!(file instanceof File) || !file.size) throw new Error('Seleziona un PDF.');
                                    const m = await store.prepareMaterial(file, plan.subject, me.id, String(data.get('title') || ''), String(data.get('description') || ''));
                                    store.mutate(s => store.addMaterialInState(s, m));
                                    store.toast('Materiale pubblicato · +15 punti');
                                    addPdf(m.id);
                                    uploadOpen = false;
                                    $el.reset();
                                } catch (err) {
                                    uErr = err instanceof Error ? err.message : 'Caricamento non riuscito.';
                                } finally {
                                    uBusy = false;
                                }
                            })()
                        "
                        class="grid gap-4"
                    >
                        @csrf
                        <x-ui.honeypot />
                        <p class="text-muted">Carica un PDF fino a 1 MB. Il documento resta in questo browser.</p>
                        <x-ui.label title="Titolo (facoltativo)">
                            <x-ui.input name="title" maxlength="100" />
                        </x-ui.label>
                        <x-ui.label title="Descrizione">
                            <x-ui.textarea name="description" required maxlength="500"></x-ui.textarea>
                        </x-ui.label>
                        <x-ui.label title="File PDF">
                            <x-ui.input :safe="false" name="file" type="file" required accept="application/pdf,.pdf" />
                        </x-ui.label>
                        <p x-show="uErr" x-cloak role="alert" class="text-red-800" x-text="uErr"></p>
                        <x-ui.button type="submit" variant="primary" class="justify-self-start" x-bind:disabled="uBusy">
                            <span x-text="uBusy ? 'Caricamento…' : 'Pubblica materiale'"></span>
                        </x-ui.button>
                    </form>
                </x-ui.modal>
            </div>
        </template>
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('recappPlanEditor', () => {
        const h = window.RecAppHelpers;
        return {
            stages: ['Informazioni', 'Materiali', 'Quiz', 'Organizzazione', 'Pubblicazione'],
            guideNext: ['Continua ai materiali', 'Continua ai quiz', 'Vai al riordino', 'Rivedi e pubblica'],
            modelQuizTitles: h.modelQuizTitles,
            blockedReason: null,
            existing: null,
            plan: null,
            step: 0,
            furthest: 0,
            error: '',
            coverError: '',
            uploadOpen: false,
            selectedPdf: '',
            dragging: null,
            init() {
                const store = this.$store.recapp;
                const me = store.me;
                const params = new URLSearchParams(window.location.search);
                const editId = params.get('edit');
                const found = editId ? store.state.plans.find((p) => p.id === editId && p.author === me?.id) : null;
                if (editId && !found) {
                    this.blockedReason = 'edit';
                    return;
                }
                const subject = store.subjectOf(found?.subject || params.get('subject') || '');
                if (!subject) {
                    this.blockedReason = 'subject';
                    return;
                }
                this.existing = found ? structuredClone(found) : null;
                this.plan = found
                    ? structuredClone(found)
                    : {
                        id: h.uid(),
                        title: '',
                        description: '',
                        author: me?.id || '',
                        subject: subject.id,
                        difficulty: 'Base',
                        minutes: 90,
                        followers: 0,
                        rating: 0,
                        items: [],
                        date: new Date().toISOString(),
                        draft: true,
                    };
            },
            get missionKey() {
                return h.planGuideKey(this.$store.recapp.me?.id || '');
            },
            get guided() {
                const store = this.$store.recapp;
                return !!store.me && (!this.existing || !!this.existing.draft) && !store.state.preferences[this.missionKey];
            },
            get counts() {
                return this.$store.recapp.planCounts(this.plan);
            },
            get availableFiles() {
                if (!this.plan) return [];
                return this.$store.recapp.state.materials.filter(
                    (m) => m.subject === this.plan.subject && !this.plan.items.some((i) => i.kind === 'pdf' && i.material === m.id)
                );
            },
            get pdfItems() {
                return (this.plan?.items || []).filter((x) => x.kind === 'pdf');
            },
            get quizItems() {
                return (this.plan?.items || []).filter((x) => x.kind === 'quiz');
            },
            validQuiz(q) {
                return (
                    q.title.trim() &&
                    q.description.trim() &&
                    q.threshold >= 1 &&
                    q.threshold <= 100 &&
                    q.questions.length > 0 &&
                    q.questions.every(
                        (x) =>
                            x.text.trim() &&
                            x.explanation.trim() &&
                            x.points > 0 &&
                            x.options.length >= 2 &&
                            x.options.every((o) => o.trim()) &&
                            new Set(x.options.map((o) => o.trim().toLowerCase())).size === x.options.length &&
                            x.correct < x.options.length
                    )
                );
            },
            get titleOk() {
                return !!this.plan && this.plan.title.trim().length >= 3 && this.plan.description.trim() && this.plan.minutes >= 1 && this.plan.minutes <= 3000;
            },
            get validQuizCount() {
                return this.quizItems.filter((q) => this.validQuiz(q)).length;
            },
            get arranged() {
                return !!this.plan?.guideReordered && h.hasGuidedOrder(this.plan?.items || []);
            },
            get validStages() {
                return [
                    !!this.titleOk,
                    this.counts.pdf >= (this.guided ? 2 : 1),
                    this.validQuizCount === this.counts.quiz && (!this.guided || this.counts.quiz >= 2),
                    this.guided ? this.arranged : (this.plan?.items.length || 0) > 0,
                    true,
                ];
            },
            get stageMessages() {
                return [
                    'Inserisci un titolo di almeno 3 caratteri, una descrizione e una durata valida.',
                    this.guided ? 'Aggiungi almeno due PDF.' : 'Aggiungi almeno un PDF.',
                    this.guided
                        ? 'Completa almeno due quiz, con risposte distinte e una spiegazione per ogni domanda.'
                        : 'Completa i quiz: usa risposte distinte e inserisci una spiegazione per ogni domanda.',
                    this.guided ? 'Sposta i quiz per ottenere PDF → quiz → PDF → quiz.' : 'Aggiungi contenuti al piano.',
                ];
            },
            get firstBlocked() {
                return this.validStages.findIndex((ready) => !ready);
            },
            get guideEntry() {
                return h.planGuideInstructions[this.step] || h.planGuideInstructions[0];
            },
            get guideStatus() {
                return [
                    this.validStages[0] ? 'Titolo e descrizione pronti' : 'Inserisci titolo, descrizione e durata',
                    `${Math.min(this.counts.pdf, 2)} di 2 dispense aggiunte`,
                    `${Math.min(this.validQuizCount, 2)} di 2 quiz completi`,
                    this.arranged ? 'Sequenza verificata' : 'Riordina la sequenza per proseguire',
                    'Ultimo passaggio: pubblicazione',
                ][this.step];
            },
            isSuggested(item) {
                return this.guided && this.step === 3 && !this.arranged && item.id === this.quizItems[0]?.id;
            },
            itemName(item) {
                if (item.kind === 'pdf') {
                    return this.$store.recapp.state.materials.find((m) => m.id === item.material)?.title || 'PDF';
                }
                return item.title || 'Quiz senza titolo';
            },
            fillExample() {
                const name = this.$store.recapp.subjectName(this.plan.subject) || 'questa materia';
                this.plan.title = `Ripasso guidato di ${name}`;
                this.plan.description = 'Un percorso con due dispense e due quiz per ripassare i concetti chiave.';
                this.plan.minutes = 30;
            },
            async handleCover(e) {
                const f = e.target.files?.[0];
                if (!f) return;
                try {
                    if (!/^image\/(png|jpeg|gif|webp)$/.test(f.type)) {
                        throw new Error('Seleziona un’immagine PNG, JPEG, GIF o WebP.');
                    }
                    this.plan.cover = await this.$store.recapp.readFile(f);
                    this.coverError = '';
                } catch (err) {
                    this.coverError = err instanceof Error ? err.message : 'Copertina non disponibile.';
                }
            },
            addPdf(id) {
                if (!id || this.plan.items.some((i) => i.kind === 'pdf' && i.material === id)) return;
                this.plan.items.push({ id: h.uid(), kind: 'pdf', material: id });
                this.selectedPdf = '';
            },
            addQuiz(slot) {
                const quiz = slot === undefined
                    ? {
                        id: h.uid(),
                        kind: 'quiz',
                        title: '',
                        description: '',
                        threshold: 70,
                        questions: [{ text: '', options: ['', '', ''], correct: 0, explanation: '', points: 1 }],
                    }
                    : h.makeModelQuiz(slot, `${this.plan.id}:modello-${slot}`);
                if (this.plan.items.some((i) => i.id === quiz.id)) return;
                this.plan.items.push(quiz);
            },
            addQuestion(quiz) {
                quiz.questions.push({ text: '', options: ['', '', ''], correct: 0, explanation: '', points: 1 });
            },
            removeOption(q, j) {
                if (q.options.length <= 2) return;
                q.options.splice(j, 1);
                q.correct = q.correct === j ? 0 : q.correct > j ? q.correct - 1 : q.correct;
            },
            removeItem(id) {
                this.plan.items = this.plan.items.filter((x) => x.id !== id);
            },
            move(from, to) {
                const items = [...this.plan.items];
                const a = items.findIndex((i) => i.id === from);
                const b = items.findIndex((i) => i.id === to);
                if (a < 0 || b < 0 || a === b) return;
                const [item] = items.splice(a, 1);
                items.splice(b, 0, item);
                this.plan.items = items;
                if (this.guided && this.step === 3) {
                    this.plan.guideReordered = true;
                }
            },
            onDragStart(e, id) {
                this.dragging = id;
                e.dataTransfer.setData('text/plain', id);
                e.dataTransfer.effectAllowed = 'move';
            },
            onDrop(e, targetId) {
                const from = this.dragging || e.dataTransfer.getData('text/plain');
                this.move(from, targetId);
                this.dragging = null;
            },
            go(target) {
                this.error = '';
                this.step = target;
                this.$nextTick(() => this.$refs.stepHeading?.focus());
            },
            save(draft) {
                const cleanTitle = window.RecAppSecurity.sanitizeText(this.plan.title).trim();
                const cleanDesc = window.RecAppSecurity.sanitizeText(this.plan.description, { allowNewlines: true }).trim();
                if (draft && !cleanTitle) {
                    this.error = 'Inserisci il titolo prima di salvare la bozza.';
                    return;
                }
                if (!draft && this.firstBlocked >= 0) {
                    this.go(this.firstBlocked);
                    this.error = this.stageMessages[this.firstBlocked];
                    return;
                }
                const saved = {
                    ...structuredClone(this.plan),
                    title: cleanTitle,
                    description: cleanDesc,
                    draft,
                    date: new Date().toISOString(),
                };
                const store = this.$store.recapp;
                const isGuided = this.guided;
                const mKey = this.missionKey;
                store.mutate((s) => {
                    const progress = { ...s.progress };
                    if (this.existing && !draft) {
                        for (const [key, pr] of Object.entries(progress)) {
                            if (!key.endsWith(`:${saved.id}`)) continue;
                            const done = [];
                            for (const item of saved.items) {
                                if (!pr.done.includes(item.id)) break;
                                done.push(item.id);
                            }
                            progress[key] = { ...pr, done, current: saved.items.find((x) => !done.includes(x.id))?.id };
                        }
                    }
                    return {
                        ...s,
                        progress,
                        preferences: !draft && isGuided ? { ...s.preferences, [mKey]: true } : s.preferences,
                        plans: s.plans.some((p) => p.id === saved.id)
                            ? s.plans.map((p) => (p.id === saved.id ? saved : p))
                            : [saved, ...s.plans],
                    };
                });
                store.toast(draft ? 'Bozza salvata.' : isGuided ? 'Missione completata: hai pubblicato il tuo piano.' : 'Piano pubblicato.');
                window.location.href = draft ? `/subjects/${saved.subject}/plans?tab=bozze` : `/plans/${saved.id}`;
            },
            next(e) {
                const check = window.RecAppSecurity.guardForm(e.target);
                if (!check.ok) {
                    this.error = check.message;
                    return;
                }
                this.error = '';
                if (this.step === 4) {
                    this.save(false);
                    return;
                }
                if (!this.validStages[this.step]) {
                    this.error = this.stageMessages[this.step];
                    return;
                }
                this.go(this.step + 1);
                this.furthest = Math.max(this.furthest, this.step);
            },
        };
    });
});
@endscript
