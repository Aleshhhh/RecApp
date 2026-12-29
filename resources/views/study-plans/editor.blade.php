@extends('layouts.app')

@section('title', 'Crea piano di studio')

@section('content')
    @php
        $coursesPayload = $courses->map(static fn ($course): array => [
            'id' => $course->id,
            'code' => $course->code,
            'name' => $course->name,
            'materials' => $course->materials->map(static fn ($m): array => [
                'id' => $m->id,
                'title' => $m->title,
                'type' => $m->type->label(),
            ])->values()->all(),
        ])->values()->all();

        // The label component takes a title, the question number is only known to Alpine.
        $questionTitle = new \Illuminate\Support\HtmlString('<span x-text="`Domanda ${qIdx + 1}`">Domanda</span>');

        $rawOldItems = old('items');
        $initialItems = [];

        if (is_array($rawOldItems) && $rawOldItems !== []) {
            foreach ($rawOldItems as $oldItem) {
                if (! is_array($oldItem)) {
                    continue;
                }

                $quiz = is_array($oldItem['quiz'] ?? null) ? $oldItem['quiz'] : null;
                $rawQuestions = is_array($quiz['questions'] ?? null) ? $quiz['questions'] : [];
                $hydratedQuestions = [];

                foreach ($rawQuestions as $oldQuestion) {
                    if (! is_array($oldQuestion)) {
                        continue;
                    }

                    $opts = array_values(is_array($oldQuestion['options'] ?? null) ? $oldQuestion['options'] : []);
                    $hydratedQuestions[] = [
                        'type' => (string) ($oldQuestion['type'] ?? 'multiple_choice'),
                        'prompt' => (string) ($oldQuestion['prompt'] ?? ''),
                        'optionA' => (string) ($opts[0] ?? ''),
                        'optionB' => (string) ($opts[1] ?? ''),
                        'optionC' => (string) ($opts[2] ?? ''),
                        'optionD' => (string) ($opts[3] ?? ''),
                        'correct_answer' => (string) ($oldQuestion['correct_answer'] ?? ''),
                        'explanation' => (string) ($oldQuestion['explanation'] ?? ''),
                    ];
                }

                $initialItems[] = [
                    'material_id' => (string) ($oldItem['material_id'] ?? ''),
                    'title' => (string) ($oldItem['title'] ?? ''),
                    'notes' => (string) ($oldItem['notes'] ?? ''),
                    'hasQuiz' => $quiz !== null,
                    'quizTitle' => (string) ($quiz['title'] ?? ''),
                    'questions' => $hydratedQuestions,
                    'aiQuestionCount' => '5',
                    'aiDifficulty' => 'intermedio',
                    'aiIncludeOpenEnded' => true,
                    'aiFocusNotes' => '',
                    'aiLoading' => false,
                    'aiError' => '',
                    'aiSuccess' => '',
                ];
            }
        }
    @endphp

    <div
        x-data="studyPlanEditor({
            courses: @js($coursesPayload),
            initialCourseId: @js((string) old('course_id', (string) ($selectedCourseId ?? ''))),
            initialTitle: @js((string) old('title', '')),
            initialItems: @js($initialItems),
            aiQuizEnabled: @js((bool) ($aiQuizEnabled ?? false)),
            aiQuizEndpoint: @js(route('study-plans.quiz.generate-ai')),
        })"
        class="space-y-6"
    >
        <x-ui.title
            icon="pencil"
            :tone="5"
            video="plan-editor"
            title="Crea un piano di studio"
            description="Organizza i materiali del tuo corso in un percorso sequenziale con quiz opzionali e Spaced Retrieval."
        />

        @if ($courses->isEmpty())
            <x-ui.empty title="Nessun insegnamento disponibile" description="Iscriviti prima ad almeno un insegnamento per creare un piano di studio.">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('materials.subjects')">Vai alle materie</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        @else
            <x-recapp.plan-guide />

            <form
                method="POST"
                action="{{ route('study-plans.store') }}"
                class="grid gap-5 rounded-2xl border border-line bg-panel p-5 sm:p-6"
                x-init="$watch('items', () => $el.dispatchEvent(new Event('input', { bubbles: true })))"
                {{-- Enter in a field must not save a plan half written: its files cannot change afterwards. --}}
                x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()"
                x-on:recapp-draft-keep="$event.detail.state = items"
                x-on:recapp-draft-back="$nextTick(() => { items = $event.detail.state.map((item) => ({ ...item, aiLoading: false })); })"
            >
                @csrf
                <x-ui.honeypot />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.label title="Insegnamento">
                        <x-ui.select name="course_id" required x-model="courseId">
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" x-text="courseLabel({{ $course->id }})">{{ $course->name }} ({{ $course->code }}), {{ trans_choice('{0}nessun PDF|[1,*]:count PDF', $course->materials->count()) }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.field-error name="course_id" />
                    </x-ui.label>

                    <x-ui.label title="Titolo del piano">
                        <x-ui.input name="title" required maxlength="180" x-model="planTitle" value="{{ old('title') }}" placeholder="Es. Ripasso completo Analisi I" />
                        <x-ui.field-error name="title" />
                    </x-ui.label>
                </div>

                <x-ui.label title="Descrizione (facoltativa)">
                    <x-ui.textarea name="description" rows="3" maxlength="2000">{{ old('description') }}</x-ui.textarea>
                    <x-ui.field-error name="description" />
                </x-ui.label>

                <div class="flex flex-wrap gap-x-6 gap-y-2 rounded-xl bg-surface px-4 py-3">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-bold text-ink">
                        <input type="hidden" name="spaced_retrieval_enabled" value="0">
                        <input type="checkbox" name="spaced_retrieval_enabled" value="1" @checked(old('spaced_retrieval_enabled', true))>
                        <span>Attiva ripasso distribuito (Spaced Retrieval)</span>
                    </label>

                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-bold text-ink">
                        <input type="hidden" name="is_public" value="0">
                        <input type="checkbox" name="is_public" value="1" @checked(old('is_public', true))>
                        <span>Rendi pubblico e importabile dagli altri studenti del corso</span>
                    </label>
                </div>

                <div class="grid gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-extrabold">Elementi del percorso (ordine sequenziale)</h2>
                        <x-ui.button type="button" variant="secondary" x-on:click="addItem()">
                            <x-ui.icon name="plus" :size="16" />
                            Aggiungi materiale
                        </x-ui.button>
                    </div>
                    <x-ui.field-error name="items" />

                    <div
                        x-show="currentMaterials.length === 0"
                        x-cloak
                        role="status"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-warning-soft/40 px-4 py-3 text-sm text-warning"
                    >
                        <span>Nessun materiale PDF disponibile per questo insegnamento: carica il primo.</span>
                        <button type="button" class="inline-flex min-h-11 items-center gap-1.5 font-bold underline" x-on:click="askPdf(items[0])">
                            <x-ui.icon name="upload" :size="15" />
                            Carica un PDF
                        </button>
                    </div>

                    <div class="divide-y divide-line rounded-xl bg-surface/70 px-4">
                        <template x-for="(item, idx) in items" :key="idx">
                            <div class="grid gap-3 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <strong class="font-display text-base text-brand tabular-nums" x-text="`Passaggio ${idx + 1}`"></strong>
                                    <div class="flex items-center gap-1">
                                        <x-ui.button type="button" variant="icon" x-on:click="moveItem(idx, -1)" ::disabled="idx === 0" ::aria-label="`Sposta su passaggio ${idx + 1}`">
                                            <x-ui.icon name="arrow-up" :size="16" />
                                        </x-ui.button>
                                        <x-ui.button type="button" variant="icon" x-on:click="moveItem(idx, 1)" ::disabled="idx === items.length - 1" ::aria-label="`Sposta giù passaggio ${idx + 1}`">
                                            <x-ui.icon name="arrow-down" :size="16" />
                                        </x-ui.button>
                                        <x-ui.button type="button" variant="danger-subtle" class="!px-3" x-show="items.length > 1" x-on:click="removeItem(idx)" ::aria-label="`Rimuovi passaggio ${idx + 1}`">
                                            Rimuovi passaggio
                                        </x-ui.button>
                                    </div>
                                </div>

                                <div class="grid items-start gap-3 sm:grid-cols-2">
                                    <div class="grid gap-1">
                                        <x-ui.label title="Materiale didattico">
                                            <x-ui.select
                                                x-bind:name="`items[${idx}][material_id]`"
                                                x-model="item.material_id"
                                                required
                                            >
                                                <option value="">Seleziona un PDF…</option>
                                                <template x-for="m in currentMaterials" :key="m.id">
                                                    <option :value="String(m.id)" x-text="`${m.title} (${m.type})`"></option>
                                                </template>
                                            </x-ui.select>
                                        </x-ui.label>
                                        <x-ui.button type="button" variant="subtle" data-tour="plan-upload" class="justify-self-start !px-2.5" x-on:click="askPdf(item)">
                                            <x-ui.icon name="upload" :size="15" />
                                            Carica un PDF
                                        </x-ui.button>
                                        <p x-show="uploadDone === item" x-cloak role="status" class="recapp-enter flex items-center gap-1.5 px-2.5 text-xs font-bold text-success">
                                            <x-ui.icon name="check" :size="15" />
                                            Materiale didattico caricato con successo! È già scelto qui sopra.
                                        </p>
                                    </div>

                                    <x-ui.label title="Titolo personalizzato (facoltativo)">
                                        <x-ui.input
                                            type="text"
                                            x-bind:name="`items[${idx}][title]`"
                                            x-model="item.title"
                                            maxlength="180"
                                        />
                                    </x-ui.label>
                                </div>

                                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-bold text-ink">
                                    <input type="checkbox" x-model="item.hasQuiz" x-on:change="if (item.hasQuiz && item.questions.length === 0) addQuestion(idx)">
                                    <span>Associa un quiz di verifica a questo passaggio</span>
                                </label>

                                <template x-if="item.hasQuiz">
                                    <div class="recapp-enter grid gap-3 border-l-2 border-brand/30 pl-4">
                                        @if ($aiQuizEnabled)
                                        <div class="grid gap-3 rounded-xl border border-line bg-panel p-4">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <x-ui.icon name="sparkles" :size="16" class="text-brand" />
                                                <h3 class="font-display text-sm font-extrabold text-ink">Genera bozza con AI</h3>
                                            </div>

                                                <p class="text-xs text-muted">
                                                    L’AI legge il testo del PDF scelto e prepara domande che puoi modificare prima di salvare il piano. Il testo viene inviato a un servizio esterno.
                                                </p>
                                                <div class="grid gap-3 sm:grid-cols-2">
                                                    <x-ui.label title="Numero di domande">
                                                        <x-ui.select x-model="item.aiQuestionCount" x-bind:aria-label="`Numero di domande AI passaggio ${idx + 1}`">
                                                            <option value="3">3 domande</option>
                                                            <option value="5">5 domande</option>
                                                            <option value="8">8 domande</option>
                                                            <option value="10">10 domande</option>
                                                        </x-ui.select>
                                                    </x-ui.label>

                                                    <x-ui.label title="Difficoltà">
                                                        <x-ui.select x-model="item.aiDifficulty" x-bind:aria-label="`Difficoltà quiz AI passaggio ${idx + 1}`">
                                                            <option value="base">Base</option>
                                                            <option value="intermedio">Intermedio</option>
                                                            <option value="avanzato">Avanzato</option>
                                                        </x-ui.select>
                                                    </x-ui.label>
                                                </div>

                                                <x-ui.label title="Indicazioni opzionali">
                                                    <x-ui.input
                                                        type="text"
                                                        x-model="item.aiFocusNotes"
                                                        maxlength="2000"
                                                        x-bind:aria-label="`Indicazioni per quiz AI passaggio ${idx + 1}`"
                                                        placeholder="Es. Concentrati su teoremi principali ed esercizi svolti"
                                                    />
                                                </x-ui.label>

                                                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-bold text-ink">
                                                    <input type="checkbox" x-model="item.aiIncludeOpenEnded">
                                                    <span>Includi domande a risposta aperta</span>
                                                </label>

                                                <div class="flex flex-wrap items-center gap-3">
                                                    <x-ui.button
                                                        type="button"
                                                        variant="secondary"
                                                        x-on:click="generateAiQuiz(idx)"
                                                        x-bind:disabled="item.aiLoading || !item.material_id"
                                                    >
                                                        <x-ui.icon name="sparkles" :size="16" />
                                                        <span x-text="item.aiLoading ? 'Generazione in corso…' : 'Genera domande con AI'"></span>
                                                    </x-ui.button>
                                                    <span x-show="!item.material_id" class="text-xs text-muted">
                                                        Seleziona prima un materiale didattico.
                                                    </span>
                                                </div>

                                                <div
                                                    x-show="item.aiError !== ''"
                                                    x-cloak
                                                    role="alert"
                                                    class="rounded-xl border border-danger/40 bg-danger-soft px-3 py-2 text-xs font-bold text-danger"
                                                    x-text="item.aiError"
                                                ></div>

                                                <div
                                                    x-show="item.aiSuccess !== ''"
                                                    x-cloak
                                                    role="status"
                                                    class="rounded-xl border border-success/40 bg-success-soft px-3 py-2 text-xs font-bold text-success"
                                                    x-text="item.aiSuccess"
                                                ></div>
                                        </div>
                                        @endif

                                        <x-ui.label title="Titolo del quiz">
                                            <x-ui.input
                                                type="text"
                                                x-bind:name="`items[${idx}][quiz][title]`"
                                                x-model="item.quizTitle"
                                                required
                                                maxlength="180"
                                                placeholder="Es. Verifica capitolo 1"
                                            />
                                        </x-ui.label>

                                        <div class="divide-y divide-line">
                                            <template x-for="(q, qIdx) in item.questions" :key="qIdx">
                                                <div class="grid gap-2.5 py-3">
                                                    <div x-show="item.questions.length > 1" class="flex justify-end">
                                                        <x-ui.button type="button" variant="danger-subtle" class="!px-3" x-on:click="removeQuestion(idx, qIdx)" ::aria-label="`Elimina domanda ${qIdx + 1}`">
                                                            Elimina domanda
                                                        </x-ui.button>
                                                    </div>
                                                    <x-ui.label :title="$questionTitle">
                                                        <x-ui.input
                                                            type="text"
                                                            x-bind:name="`items[${idx}][quiz][questions][${qIdx}][prompt]`"
                                                            x-model="q.prompt"
                                                            required
                                                            maxlength="1000"
                                                        />
                                                    </x-ui.label>
                                                    <x-ui.label title="Tipo di domanda">
                                                        <x-ui.select
                                                            x-bind:name="`items[${idx}][quiz][questions][${qIdx}][type]`"
                                                            x-model="q.type"
                                                            x-on:change="q.correct_answer = ''; q.correctKey = ''"
                                                            x-bind:aria-label="`Tipo di domanda ${qIdx + 1}`"
                                                        >
                                                            <option value="multiple_choice">Risposta multipla</option>
                                                            <option value="open_ended">Risposta aperta (auto-verifica)</option>
                                                        </x-ui.select>
                                                    </x-ui.label>
                                                    <template x-if="q.type === 'multiple_choice'">
                                                        <div class="grid gap-2.5">
                                                            <div class="grid gap-2 sm:grid-cols-2">
                                                                <x-ui.label title="Opzione A">
                                                                    <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" maxlength="500" x-model="q.optionA" x-on:input="if (q.correctKey === 'optionA' && q.optionA.trim() === '') q.correctKey = ''" x-bind:aria-label="`Opzione A domanda ${qIdx + 1}`" required />
                                                                </x-ui.label>
                                                                <x-ui.label title="Opzione B">
                                                                    <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" maxlength="500" x-model="q.optionB" x-on:input="if (q.correctKey === 'optionB' && q.optionB.trim() === '') q.correctKey = ''" x-bind:aria-label="`Opzione B domanda ${qIdx + 1}`" required />
                                                                </x-ui.label>
                                                                <x-ui.label title="Opzione C (facoltativa)">
                                                                    <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" maxlength="500" x-model="q.optionC" x-on:input="if (q.correctKey === 'optionC' && q.optionC.trim() === '') q.correctKey = ''" x-bind:aria-label="`Opzione C (facoltativa) domanda ${qIdx + 1}`" />
                                                                </x-ui.label>
                                                                <x-ui.label title="Opzione D (facoltativa)">
                                                                    <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" maxlength="500" x-model="q.optionD" x-on:input="if (q.correctKey === 'optionD' && q.optionD.trim() === '') q.correctKey = ''" x-bind:aria-label="`Opzione D (facoltativa) domanda ${qIdx + 1}`" />
                                                                </x-ui.label>
                                                            </div>
                                                            <input type="hidden" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][correct_answer]`" x-bind:value="answerOf(q)">
                                                            <x-ui.label title="Risposta corretta">
                                                                <x-ui.select
                                                                    x-model="q.correctKey"
                                                                    x-bind:aria-label="`Risposta corretta domanda ${qIdx + 1}`"
                                                                    required
                                                                >
                                                                    <option value="">Seleziona la risposta corretta tra le opzioni…</option>
                                                                    <template x-for="choice in optionChoices(q)" :key="choice.key">
                                                                        <option :value="choice.key" :selected="choice.key === q.correctKey" x-text="choice.text"></option>
                                                                    </template>
                                                                </x-ui.select>
                                                            </x-ui.label>
                                                        </div>
                                                    </template>
                                                    <template x-if="q.type !== 'multiple_choice'">
                                                        <x-ui.label title="Risposta corretta">
                                                            <x-ui.input
                                                                type="text"
                                                                x-bind:name="`items[${idx}][quiz][questions][${qIdx}][correct_answer]`"
                                                                x-model="q.correct_answer"
                                                                maxlength="1000"
                                                                x-bind:aria-label="`Risposta corretta domanda ${qIdx + 1}`"
                                                                required
                                                                placeholder="Soluzione di riferimento per l'auto-verifica"
                                                            />
                                                        </x-ui.label>
                                                    </template>
                                                    <x-ui.label title="Spiegazione (facoltativa)">
                                                        <x-ui.input
                                                            type="text"
                                                            x-bind:name="`items[${idx}][quiz][questions][${qIdx}][explanation]`"
                                                            x-model="q.explanation"
                                                            x-bind:aria-label="`Spiegazione (facoltativa) domanda ${qIdx + 1}`"
                                                            maxlength="1000"
                                                        />
                                                    </x-ui.label>
                                                </div>
                                            </template>
                                        </div>

                                        <x-ui.button type="button" variant="secondary" class="justify-self-start" x-on:click="addQuestion(idx)">
                                            <x-ui.icon name="plus" :size="16" />
                                            Aggiungi domanda
                                        </x-ui.button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <template x-if="removed.length > 0">
                    <div class="recapp-enter fixed right-4 bottom-4 left-4 z-40 flex items-center justify-between gap-3 rounded-2xl border border-line bg-panel py-2 pr-2 pl-4 shadow-lg max-md:bottom-[calc(4.25rem+env(safe-area-inset-bottom))] sm:left-auto sm:max-w-lg">
                        <p id="removed-text" role="status" class="min-w-0 text-sm font-bold text-ink" x-text="removed.at(-1)?.text"></p>
                        <div class="flex shrink-0 items-center gap-1">
                            <x-ui.button type="button" variant="secondary" id="give-back" aria-describedby="removed-text" x-on:click="removed.pop().giveBack()">Ripristina</x-ui.button>
                            <x-ui.button type="button" variant="icon" aria-label="Chiudi avviso" x-on:click="removed = []">
                                <x-ui.icon name="x" :size="17" />
                            </x-ui.button>
                        </div>
                    </div>
                </template>

                <div class="flex flex-wrap gap-2 pt-2">
                    <x-ui.button type="submit" variant="primary">
                        Salva piano di studio
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('dashboard')">
                        Annulla
                    </x-ui.button>
                </div>
            </form>

            {{-- Outside the plan: a form cannot hold another one. --}}
            <x-ui.modal title="Carica un PDF per il piano" open-expr="uploadFor !== null" close-expr="uploadFor = null">
                <x-recapp.material-form in-plan cancel="uploadFor = null" x-on:submit.prevent="uploadPdf($event)">
                    <div x-show="uploadError !== ''" x-cloak class="grid gap-2 md:col-span-2">
                        <x-ui.notice tone="danger" role="alert"><span x-text="uploadError"></span></x-ui.notice>
                        <x-ui.button type="button" variant="soft" class="justify-self-start" x-show="uploadTwin !== null" x-on:click="useMaterial(uploadTwin)">
                            <x-ui.icon name="check" :size="16" />
                            Usa quello già presente
                        </x-ui.button>
                    </div>
                </x-recapp.material-form>
            </x-ui.modal>
        @endif
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    const planGuideStages = [
        {
            title: 'Scegli l’insegnamento e dai un nome al percorso',
            text: 'Seleziona il corso di riferimento e inserisci un titolo chiaro per il piano di studio. Puoi aggiungere una descrizione e attivare lo Spaced Retrieval.',
        },
        {
            title: 'Seleziona i materiali nell’ordine di studio',
            text: 'Associa almeno un materiale didattico al primo passaggio. Puoi aggiungere altri passaggi e riordinarli con le frecce ↑ e ↓: lo sblocco seguirà questa sequenza.',
        },
        {
            title: 'Arricchisci il percorso con un quiz (facoltativo)',
            text: 'Puoi associare un quiz di verifica manuale a ciascun passaggio, oppure passare direttamente al salvataggio.',
            aiText: 'Puoi associare un quiz di verifica manuale o generare una bozza assistita da AI per ciascun passaggio, oppure passare direttamente al salvataggio.',
        },
        {
            title: 'Controlla i dettagli e salva il piano',
            text: 'Tutto è pronto: verifica visibilità pubblica, Spaced Retrieval e ordine dei passaggi, poi premi Salva piano di studio.',
        },
    ];

    const blankItem = () => ({
        material_id: '',
        title: '',
        notes: '',
        hasQuiz: false,
        quizTitle: '',
        questions: [],
        aiQuestionCount: '5',
        aiDifficulty: 'intermedio',
        aiIncludeOpenEnded: true,
        aiFocusNotes: '',
        aiLoading: false,
        aiError: '',
        aiSuccess: '',
    });
    const blankQuestion = () => ({
        type: 'multiple_choice',
        prompt: '',
        optionA: '',
        optionB: '',
        optionC: '',
        optionD: '',
        correct_answer: '',
        correctKey: '',
        explanation: '',
    });
    const isBlank = (piece, blank) => JSON.stringify(piece) === JSON.stringify(blank);

    window.Alpine.data('studyPlanEditor', ({ courses, initialCourseId, initialTitle = '', initialItems, aiQuizEnabled, aiQuizEndpoint }) => ({
        courses,
        courseId: initialCourseId,
        planTitle: String(initialTitle ?? ''),
        aiQuizEnabled: Boolean(aiQuizEnabled),
        aiQuizEndpoint,
        items: initialItems.length > 0 ? initialItems : [blankItem()],
        removed: [], // What was taken away and can still come back, the latest at the end.
        uploadFor: null, // The step waiting for a new PDF.
        uploadError: '',
        uploadTwin: null, // The material that already holds the chosen file.
        uploadDone: null, // The step that has just received its PDF.
        init() {
            this.items.forEach((item) => item.questions.forEach((q) => { q.correctKey = this.keyOfAnswer(q); }));
            // The old course's materials are not offered anymore: forget them.
            this.$watch('courseId', () => this.items.forEach((item) => { item.material_id = ''; }));
        },
        get currentCourse() {
            return this.courses.find((c) => String(c.id) === String(this.courseId));
        },
        get currentMaterials() {
            return this.currentCourse?.materials ?? [];
        },
        courseLabel(id) {
            const { name, code, materials } = this.courses.find((c) => c.id === id);
            return `${name} (${code}), ${materials.length === 0 ? 'nessun' : materials.length} PDF`;
        },
        get guideHasMeta() {
            return String(this.courseId ?? '').trim() !== '' && String(this.planTitle ?? '').trim().length >= 3;
        },
        get guideHasMaterials() {
            return this.items.length > 0 && this.items.every((item) => this.currentMaterials.some((m) => String(m.id) === String(item.material_id)));
        },
        get guideHasQuiz() {
            return this.items.some((item) => item.hasQuiz && String(item.quizTitle ?? '').trim() !== '' && Array.isArray(item.questions) && item.questions.some((q) => String(q.prompt ?? '').trim() !== '' && this.answerOf(q) !== ''));
        },
        get guideQuizzesValid() {
            return this.items.every((item) => {
                if (!item.hasQuiz) {
                    return true;
                }
                return String(item.quizTitle ?? '').trim() !== ''
                    && Array.isArray(item.questions)
                    && item.questions.length > 0
                    && item.questions.every((q) => String(q.prompt ?? '').trim() !== '' && this.answerOf(q) !== '' && this.hasEnoughOptions(q));
            });
        },
        get guideReadyToSave() {
            return this.guideHasMeta && this.guideHasMaterials && this.guideQuizzesValid;
        },
        get guideStageIndex() {
            if (!this.guideHasMeta) {
                return 0;
            }
            if (!this.guideHasMaterials) {
                return 1;
            }
            if (!this.guideQuizzesValid) {
                return 2;
            }
            return 3;
        },
        get guideEntry() {
            const stage = planGuideStages[this.guideStageIndex] ?? planGuideStages[0];
            return this.aiQuizEnabled && stage.aiText ? { ...stage, text: stage.aiText } : stage;
        },
        get guideStatus() {
            if (!this.guideHasMeta) {
                return 'Compila insegnamento e titolo (almeno 3 caratteri).';
            }
            if (this.currentMaterials.length === 0) {
                return 'Carica prima un PDF per questo insegnamento.';
            }
            if (!this.guideHasMaterials) {
                return 'Seleziona un materiale didattico in ogni passaggio.';
            }
            if (!this.guideQuizzesValid) {
                return 'Completa titolo, domande e risposte corrette dei quiz attivi.';
            }
            return 'Pronto per il salvataggio: premi Salva piano di studio.';
        },
        // The correct option is remembered by field, so editing its text keeps it correct.
        optionChoices(question) {
            return ['optionA', 'optionB', 'optionC', 'optionD']
                .map((key) => ({ key, text: String(question[key] ?? '').trim() }))
                .filter((choice) => choice.text !== '');
        },
        keyOfAnswer(question) {
            const answer = String(question.correct_answer ?? '').trim();
            return this.optionChoices(question).find((choice) => choice.text === answer)?.key ?? '';
        },
        answerOf(question) {
            const answer = question.type === 'multiple_choice' ? question[question.correctKey] : question.correct_answer;
            return String(answer ?? '').trim();
        },
        hasEnoughOptions(question) {
            if (question.type !== 'multiple_choice') {
                return true;
            }
            return String(question.optionA ?? '').trim() !== '' && String(question.optionB ?? '').trim() !== ''
                && new Set(this.optionChoices(question).map((choice) => choice.text)).size >= 2;
        },
        addItem() {
            this.items.push(blankItem());
        },
        moveItem(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.items.length) {
                return;
            }
            const [moved] = this.items.splice(index, 1);
            this.items.splice(target, 0, moved);
        },
        takeOut(list, index, blank, text) {
            const [gone] = list.splice(index, 1);
            if (isBlank(gone, blank)) {
                return;
            }
            this.removed.push({ text, giveBack: () => list.splice(index, 0, gone) });
            // Not a $ref: those are looked for from the button just pressed, which may be gone with its step.
            this.$nextTick(() => document.getElementById('give-back').focus({ preventScroll: true }));
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.takeOut(this.items, index, blankItem(), `Passaggio ${index + 1} rimosso.`);
            }
        },
        addQuestion(itemIndex) {
            this.items[itemIndex].questions.push(blankQuestion());
        },
        removeQuestion(itemIndex, qIndex) {
            this.takeOut(this.items[itemIndex].questions, qIndex, blankQuestion(), `Domanda ${qIndex + 1} del passaggio ${itemIndex + 1} eliminata.`);
        },
        askPdf(item) {
            this.uploadError = '';
            this.uploadTwin = null;
            this.uploadDone = null;
            this.uploadFor = item;
        },
        async useMaterial(material) {
            const item = this.uploadFor;
            this.uploadFor = null;
            await this.$nextTick(); // The list of the select has it now.
            item.material_id = String(material.id);
        },
        // The same request as the form of the materials page, but the plan being written stays where it is.
        async uploadPdf({ target: form, submitter }) {
            const { ok, message } = window.RecAppSecurity.guardForm(form);
            this.uploadError = message;
            this.uploadTwin = null;
            if (!ok || 'sending' in form.dataset) {
                return;
            }

            const course = this.currentCourse;
            const type = form.elements.type.selectedOptions[0].text.trim();
            const body = new FormData(form);
            // These serve once: after a refusal the same form must be able to try again. The header proves who sends.
            body.delete('_token');
            body.delete('_form_nonce');

            form.dataset.sending = '';
            submitter?.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': window.RecAppSecurity.getCsrfToken() },
                    body,
                });
                const answer = response.headers.get('Content-Type')?.includes('json') ? await response.json() : {};

                if (!response.ok) {
                    const { duplicate_of: twin, ...errors } = answer.errors ?? {};
                    this.uploadTwin = course.materials.find((m) => String(m.id) === twin?.[0]) ?? null;
                    this.uploadError = [401, 419].includes(response.status)
                        ? 'La sessione è scaduta. Ricarica la pagina: quello che hai scritto resta qui.'
                        : Object.values(errors).flat().join(' ') || answer.message || `Il server non ha accettato il file (errore ${response.status}).`;
                    return;
                }

                form.reset();
                form.dispatchEvent(new Event('input', { bubbles: true })); // Empty again: there is no draft to keep.
                if (answer.format !== 'pdf') {
                    this.uploadError = 'Il file è nel catalogo dei materiali, ma nei piani di studio si usano solo i PDF.';
                    return;
                }
                const material = { id: answer.id, title: answer.title, type };
                course.materials.push(material);
                this.uploadDone = this.uploadFor;
                await this.useMaterial(material);
            } catch (error) {
                this.uploadError = 'Errore di rete durante il caricamento: il file non è stato inviato.';
                throw error;
            } finally {
                delete form.dataset.sending;
                submitter?.removeAttribute('aria-busy');
            }
        },
        async generateAiQuiz(itemIndex) {
            const item = this.items[itemIndex];
            item.aiError = '';
            item.aiSuccess = '';

            if (!this.aiQuizEnabled) {
                item.aiError = 'La generazione automatica dei quiz con AI non è attiva in questo ambiente.';
                return;
            }

            if (!item.material_id) {
                item.aiError = 'Seleziona un materiale didattico prima di generare le domande con AI.';
                return;
            }

            item.aiLoading = true;
            try {
                const res = await fetch(this.aiQuizEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': window.RecAppSecurity.getCsrfToken(),
                    },
                    body: JSON.stringify({
                        material_id: Number(item.material_id),
                        question_count: Number(item.aiQuestionCount || 5),
                        difficulty: item.aiDifficulty || 'intermedio',
                        include_open_ended: Boolean(item.aiIncludeOpenEnded),
                        focus_notes: String(item.aiFocusNotes ?? '').trim() || null,
                    }),
                });

                let data = {};
                try {
                    data = await res.json();
                } catch {
                    data = {};
                }

                if (!res.ok) {
                    const firstValidationError = data.errors ? Object.values(data.errors).flat()[0] : null;
                    item.aiError = data.message || firstValidationError || 'Impossibile generare le domande con AI.';
                    return;
                }

                if (!item.quizTitle || String(item.quizTitle).trim() === '') {
                    item.quizTitle = data.suggested_title || '';
                }

                const generatedQuestions = Array.isArray(data.questions) ? data.questions : [];
                const drafted = generatedQuestions.map((q) => {
                    const opts = Array.isArray(q.options) ? q.options : [];
                    return {
                        type: String(q.type || 'multiple_choice'),
                        prompt: String(q.prompt || ''),
                        optionA: String(opts[0] || ''),
                        optionB: String(opts[1] || ''),
                        optionC: String(opts[2] || ''),
                        optionD: String(opts[3] || ''),
                        correct_answer: String(q.correct_answer || ''),
                        explanation: String(q.explanation || ''),
                    };
                });
                drafted.forEach((q) => { q.correctKey = this.keyOfAnswer(q); });
                const replaceQuestions = (questions) => item.questions.splice(0, item.questions.length, ...questions);
                const before = replaceQuestions(drafted);
                if (before.some((q) => !isBlank(q, blankQuestion()))) {
                    this.removed.push({ text: 'La bozza AI ha sostituito le domande di prima.', giveBack: () => replaceQuestions(before) });
                }

                const count = item.questions.length === 1 ? '1 domanda' : `${item.questions.length} domande`;
                item.aiSuccess = data.reads_material
                    ? `Bozza AI pronta (${count} sul testo del PDF). Controllala prima di salvare il piano.`
                    : `Bozza AI pronta (${count}), ma in questo PDF non c’è testo leggibile, forse perché è una scansione: le domande sono generali sull’argomento. Controllale con attenzione.`;
            } catch {
                item.aiError = 'Errore di rete durante la generazione del quiz con AI.';
            } finally {
                item.aiLoading = false;
            }
        },
    }));
});
@endscript
