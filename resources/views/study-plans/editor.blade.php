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
    @endphp

    <div
        x-data="studyPlanEditor({
            courses: @js($coursesPayload),
            initialCourseId: @js((string) old('course_id', (string) ($selectedCourseId ?? ''))),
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
            <form method="POST" action="{{ route('study-plans.store') }}" class="grid gap-5 rounded-2xl border border-line bg-white p-5 sm:p-6">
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

                <div class="flex flex-wrap gap-6 rounded-xl bg-surface p-4">
                    <label class="flex min-h-11 items-center gap-2 font-bold">
                        <input type="hidden" name="spaced_retrieval_enabled" value="0">
                        <input type="checkbox" name="spaced_retrieval_enabled" value="1" @checked(old('spaced_retrieval_enabled', true))>
                        Attiva ripasso distribuito (Spaced Retrieval)
                    </label>

                    <label class="flex min-h-11 items-center gap-2 font-bold">
                        <input type="hidden" name="is_public" value="0">
                        <input type="checkbox" name="is_public" value="1" @checked(old('is_public', true))>
                        Rendi pubblico e importabile dagli altri studenti del corso
                    </label>
                </div>

                <div class="grid gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-extrabold">Elementi del percorso (ordine sequenziale)</h2>
                        <x-ui.button type="button" variant="secondary" x-on:click="addItem()">
                            Aggiungi materiale
                        </x-ui.button>
                    </div>
                    <x-ui.field-error name="items" />

                    <template x-for="(item, idx) in items" :key="idx">
                        <div class="grid gap-3 rounded-xl border border-line bg-surface p-4">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="text-brand" x-text="`Passaggio ${idx + 1}`"></strong>
                                <button
                                    type="button"
                                    x-show="items.length > 1"
                                    x-on:click="removeItem(idx)"
                                    class="text-xs font-bold text-red-700 hover:underline"
                                >
                                    Rimuovi passaggio
                                </button>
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
                                            <option :value="m.id" x-text="`${m.title} (${m.type})`"></option>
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

                            <label class="flex items-center gap-2 text-sm font-bold">
                                <input type="checkbox" x-model="item.hasQuiz" x-on:change="if (item.hasQuiz && item.questions.length === 0) addQuestion(idx)">
                                Associa un quiz di verifica a questo passaggio
                            </label>

                            <template x-if="item.hasQuiz">
                                <div class="grid gap-3 rounded-xl border border-line bg-white p-4">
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

                                    <template x-for="(q, qIdx) in item.questions" :key="qIdx">
                                        <div class="grid gap-2 rounded-lg border border-line bg-surface p-3">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-bold text-muted" x-text="`Domanda ${qIdx + 1}`"></span>
                                                <button
                                                    type="button"
                                                    x-show="item.questions.length > 1"
                                                    x-on:click="removeQuestion(idx, qIdx)"
                                                    class="text-xs font-bold text-red-700 hover:underline"
                                                >
                                                    Elimina
                                                </button>
                                            </div>
                                            <x-ui.select
                                                x-bind:name="`items[${idx}][quiz][questions][${qIdx}][type]`"
                                                x-model="q.type"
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
                                                <div class="grid gap-2 sm:grid-cols-3">
                                                    <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" x-model="q.optionA" x-bind:aria-label="`Opzione 1 domanda ${qIdx + 1}`" required placeholder="Opzione 1" />
                                                    <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" x-model="q.optionB" x-bind:aria-label="`Opzione 2 domanda ${qIdx + 1}`" required placeholder="Opzione 2" />
                                                    <x-ui.input type="text" x-bind:name="`items[${idx}][quiz][questions][${qIdx}][options][]`" x-model="q.optionC" x-bind:aria-label="`Opzione 3 domanda ${qIdx + 1}`" placeholder="Opzione 3 (opz.)" />
                                                </div>
                                            </template>
                                            <x-ui.input
                                                type="text"
                                                x-bind:name="`items[${idx}][quiz][questions][${qIdx}][correct_answer]`"
                                                x-model="q.correct_answer"
                                                x-bind:aria-label="`Risposta corretta domanda ${qIdx + 1}`"
                                                required
                                                placeholder="Risposta corretta (o soluzione di riferimento)"
                                            />
                                        </div>
                                    </template>

                                    <x-ui.button type="button" variant="secondary" class="justify-self-start" x-on:click="addQuestion(idx)">
                                        Aggiungi domanda
                                    </x-ui.button>
                                </div>
                            </template>
                        </div>
                    </template>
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
    window.Alpine.data('studyPlanEditor', ({ courses, initialCourseId }) => ({
        courses,
        courseId: initialCourseId,
        items: [{ material_id: '', title: '', notes: '', hasQuiz: false, quizTitle: '', questions: [] }],
        get currentMaterials() {
            const match = this.courses.find((c) => String(c.id) === String(this.courseId));
            return match ? match.materials : [];
        },
        addItem() {
            this.items.push({ material_id: '', title: '', notes: '', hasQuiz: false, quizTitle: '', questions: [] });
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
