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
                ];
            }
        }

        if ($initialItems === []) {
            $initialItems = [[
                'material_id' => '',
                'title' => '',
                'notes' => '',
                'hasQuiz' => false,
                'quizTitle' => '',
                'questions' => [],
            ]];
        }
    @endphp

    <div
        x-data="studyPlanEditor({
            courses: @js($coursesPayload),
            initialCourseId: @js((string) old('course_id', (string) ($selectedCourseId ?? ''))),
            initialItems: @js($initialItems),
        })"
        class="grid gap-6"
    >
        <x-ui.title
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
            <form method="POST" action="{{ route('study-plans.store') }}" class="grid gap-5 rounded-lg border border-line bg-panel p-5 sm:p-6">
                @csrf
                <x-ui.honeypot />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.label title="Insegnamento">
                        <x-ui.select name="course_id" required x-model="courseId">
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->name }} ({{ $course->code }})</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.field-error name="course_id" />
                    </x-ui.label>

                    <x-ui.label title="Titolo del piano">
                        <x-ui.input name="title" required maxlength="180" value="{{ old('title') }}" placeholder="Es. Ripasso completo Analisi I" />
                        <x-ui.field-error name="title" />
                    </x-ui.label>
                </div>

                <x-ui.label title="Descrizione (facoltativa)">
                    <x-ui.textarea name="description" rows="3" maxlength="2000">{{ old('description') }}</x-ui.textarea>
                    <x-ui.field-error name="description" />
                </x-ui.label>

                <div class="flex flex-wrap gap-x-6 gap-y-2 rounded-md border border-line bg-surface px-4 py-2.5">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                        <input type="hidden" name="spaced_retrieval_enabled" value="0">
                        <input type="checkbox" name="spaced_retrieval_enabled" value="1" class="size-4 shrink-0 accent-brand" @checked(old('spaced_retrieval_enabled', true))>
                        <span>Attiva ripasso distribuito (Spaced Retrieval)</span>
                    </label>

                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                        <input type="hidden" name="is_public" value="0">
                        <input type="checkbox" name="is_public" value="1" class="size-4 shrink-0 accent-brand" @checked(old('is_public', true))>
                        <span>Rendi pubblico e importabile dagli altri studenti del corso</span>
                    </label>
                </div>

                <div class="grid gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-bold text-ink">Elementi del percorso (ordine sequenziale)</h2>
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
                        class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-warning-border bg-warning-surface px-4 py-3 text-sm text-warning"
                    >
                        <span>Nessun materiale PDF disponibile per questo insegnamento. Carica prima almeno un file nel catalogo.</span>
                        <a href="{{ route('materials.index') }}" class="inline-flex min-h-10 items-center gap-1.5 font-semibold underline">
                            Vai ai materiali
                            <x-ui.icon name="arrow-right" :size="14" />
                        </a>
                    </div>

                    <div class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface/60">
                        <template x-for="(item, idx) in items" :key="idx">
                            <div class="grid gap-3 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <strong class="font-mono text-sm font-semibold text-brand tabular-nums" x-text="`Passaggio ${idx + 1}`"></strong>
                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            x-on:click="moveItem(idx, -1)"
                                            :disabled="idx === 0"
                                            x-bind:aria-label="`Sposta su passaggio ${idx + 1}`"
                                            class="inline-grid min-h-11 min-w-11 place-items-center rounded-md text-muted transition-colors hover:bg-panel hover:text-brand disabled:opacity-40"
                                        >
                                            <x-ui.icon name="arrow-up" :size="16" />
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="moveItem(idx, 1)"
                                            :disabled="idx === items.length - 1"
                                            x-bind:aria-label="`Sposta giù passaggio ${idx + 1}`"
                                            class="inline-grid min-h-11 min-w-11 place-items-center rounded-md text-muted transition-colors hover:bg-panel hover:text-brand disabled:opacity-40"
                                        >
                                            <x-ui.icon name="arrow-down" :size="16" />
                                        </button>
                                        <button
                                            type="button"
                                            x-show="items.length > 1"
                                            x-on:click="removeItem(idx)"
                                            class="inline-flex min-h-11 items-center rounded-md px-2.5 text-xs font-semibold text-danger hover:bg-danger-soft hover:underline"
                                        >
                                            Rimuovi passaggio
                                        </button>
                                    </div>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <x-ui.label title="Materiale didattico">
                                        <x-ui.select
                                            x-bind:name="`items[${idx}][material_id]`"
                                            x-model="item.material_id"
                                            required
                                        >
                                            <option value="">Seleziona materiale…</option>
                                            <template x-for="m in currentMaterials" :key="m.id">
                                                <option :value="String(m.id)" x-text="`${m.title} (${m.type})`"></option>
                                            </template>
                                        </x-ui.select>
                                    </x-ui.label>

                                    <x-ui.label title="Titolo personalizzato (facoltativo)">
                                        <x-ui.input
                                            type="text"
                                            x-bind:name="`items[${idx}][title]`"
                                            x-model="item.title"
                                            maxlength="180"
                                        />
                                    </x-ui.label>
                                </div>

                                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                                    <input type="checkbox" class="size-4 shrink-0 accent-brand" x-model="item.hasQuiz" x-on:change="if (item.hasQuiz && item.questions.length === 0) addQuestion(idx)">
                                    <span>Associa un quiz di verifica a questo passaggio</span>
                                </label>

                                <template x-if="item.hasQuiz">
                                    <div class="grid gap-3 rounded-md border border-line bg-panel p-4">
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
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="font-mono text-xs font-semibold text-muted tabular-nums" x-text="`Domanda ${qIdx + 1}`"></span>
                                                        <button
                                                            type="button"
                                                            x-show="item.questions.length > 1"
                                                            x-on:click="removeQuestion(idx, qIdx)"
                                                            class="inline-flex min-h-11 items-center rounded-md px-2.5 text-xs font-semibold text-danger hover:bg-danger-soft hover:underline"
                                                        >
                                                            Elimina domanda
                                                        </button>
                                                    </div>
                                                    <x-ui.select
                                                        x-bind:name="`items[${idx}][quiz][questions][${qIdx}][type]`"
                                                        x-model="q.type"
                                                        x-on:change="q.correct_answer = ''"
                                                        x-bind:aria-label="`Tipo domanda ${qIdx + 1}`"
                                                    >
                                                        <option value="multiple_choice">Risposta multipla</option>
                                                        <option value="open_ended">Risposta aperta (auto-verifica)</option>
                                                    </x-ui.select>
                                                    <x-ui.input
                                                        type="text"
                                                        x-bind:name="`items[${idx}][quiz][questions][${qIdx}][prompt]`"
                                                        x-model="q.prompt"
                                                        x-bind:aria-label="`Testo domanda ${qIdx + 1}`"
                                                        required
                                                        placeholder="Testo della domanda"
                                                    />
                                                    <template x-if="q.type === 'multiple_choice'">
                                                        <div class="grid gap-2.5">
                                                            <div class="grid gap-2 sm:grid-cols-3">
                                                                <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" x-model="q.optionA" x-bind:aria-label="`Opzione 1 domanda ${qIdx + 1}`" required placeholder="Opzione 1" />
                                                                <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" x-model="q.optionB" x-bind:aria-label="`Opzione 2 domanda ${qIdx + 1}`" required placeholder="Opzione 2" />
                                                                <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" x-model="q.optionC" x-bind:aria-label="`Opzione 3 domanda ${qIdx + 1}`" placeholder="Opzione 3 (opz.)" />
                                                            </div>
                                                            <x-ui.select
                                                                x-bind:name="`items[${idx}][quiz][questions][${qIdx}][correct_answer]`"
                                                                x-model="q.correct_answer"
                                                                x-bind:aria-label="`Risposta corretta domanda ${qIdx + 1}`"
                                                                required
                                                            >
                                                                <option value="">Seleziona la risposta corretta tra le opzioni…</option>
                                                                <template x-for="choice in optionChoices(q)" :key="choice">
                                                                    <option :value="choice" x-text="choice"></option>
                                                                </template>
                                                            </x-ui.select>
                                                        </div>
                                                    </template>
                                                    <template x-if="q.type !== 'multiple_choice'">
                                                        <x-ui.input
                                                            type="text"
                                                            x-bind:name="`items[${idx}][quiz][questions][${qIdx}][correct_answer]`"
                                                            x-model="q.correct_answer"
                                                            x-bind:aria-label="`Soluzione di riferimento domanda ${qIdx + 1}`"
                                                            required
                                                            placeholder="Soluzione di riferimento per l'auto-verifica"
                                                        />
                                                    </template>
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

                <div class="flex flex-wrap gap-2 pt-2">
                    <x-ui.button type="submit" variant="primary">
                        Salva piano di studio
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('dashboard')">
                        Annulla
                    </x-ui.button>
                </div>
            </form>
        @endif
    </div>
@endsection

@script
document.addEventListener('alpine:init', () => {
    window.Alpine.data('studyPlanEditor', ({ courses, initialCourseId, initialItems }) => ({
        courses,
        courseId: initialCourseId,
        items: Array.isArray(initialItems) && initialItems.length > 0
            ? initialItems
            : [{ material_id: '', title: '', notes: '', hasQuiz: false, quizTitle: '', questions: [] }],
        get currentMaterials() {
            const match = this.courses.find((c) => String(c.id) === String(this.courseId));
            return match ? match.materials : [];
        },
        optionChoices(question) {
            return [question.optionA, question.optionB, question.optionC]
                .map((value) => String(value ?? '').trim())
                .filter((value, index, list) => value !== '' && list.indexOf(value) === index);
        },
        addItem() {
            this.items.push({ material_id: '', title: '', notes: '', hasQuiz: false, quizTitle: '', questions: [] });
        },
        moveItem(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.items.length) {
                return;
            }
            const [moved] = this.items.splice(index, 1);
            this.items.splice(target, 0, moved);
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },
        addQuestion(itemIndex) {
            this.items[itemIndex].questions.push({
                type: 'multiple_choice',
                prompt: '',
                optionA: '',
                optionB: '',
                optionC: '',
                correct_answer: '',
                explanation: '',
            });
        },
        removeQuestion(itemIndex, qIndex) {
            this.items[itemIndex].questions.splice(qIndex, 1);
        },
    }));
});
@endscript
