@extends('layouts.app')

@section('title', 'Correggi la domanda')

@section('content')
    @php
        $back = route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $question->quiz->study_plan_item_id]);
        $texts = old('options', $question->questionOptions->pluck('label')->all());
        $correctOption = (int) old('correct_option', $question->questionOptions->search(static fn ($option): bool => $option->is_correct));
    @endphp

    <div class="mx-auto grid w-full max-w-3xl gap-5">
        <a href="{{ $back }}" class="inline-flex min-h-11 items-center gap-1.5 justify-self-start text-sm font-bold text-brand hover:underline">
            <x-ui.icon name="arrow-left" :size="16" />
            Torna al piano di studio
        </a>

        <x-ui.title
            icon="pencil"
            :tone="5"
            class="!mb-0"
            title="Correggi la domanda"
            description="Domanda {{ $question->position }} di «{{ $question->quiz->title }}». Chi ha già svolto il quiz conserva risultato e punti."
        />

        @if ($openReports->isNotEmpty())
            <x-ui.notice tone="warning">
                <ul class="grid gap-1.5">
                    @foreach ($openReports as $report)
                        <li><strong>{{ $report->reason }}</strong>@if ($report->details)<br>{{ $report->details }}@endif</li>
                    @endforeach
                </ul>
                <p class="mt-1.5">{{ $openReports->count() === 1 ? 'Salvando la correzione, questa segnalazione si chiude.' : 'Salvando la correzione, queste segnalazioni si chiudono.' }}</p>
            </x-ui.notice>
        @endif

        <x-ui.panel class="p-5 sm:p-6">
            <form method="POST" action="{{ route('study-plans.questions.update', ['studyPlan' => $studyPlan, 'question' => $question]) }}" class="grid gap-5">
                @csrf
                @method('PATCH')
                <x-ui.honeypot />

                <x-ui.label title="Domanda">
                    <x-ui.textarea name="prompt" rows="3" maxlength="1000" required>{{ old('prompt', $question->prompt) }}</x-ui.textarea>
                    <x-ui.field-error name="prompt" />
                </x-ui.label>

                @if ($question->isMultipleChoice())
                    <fieldset>
                        <legend class="font-bold">Opzioni</legend>
                        <p class="mt-0.5 mb-2.5 text-sm text-muted">Il pallino segna la risposta corretta. Le opzioni vuote non compaiono nel quiz.</p>
                        <div class="grid gap-2">
                            @for ($i = 0; $i < max(4, count($texts)); $i++)
                                @php($letter = chr(65 + $i))
                                <div class="flex items-center gap-1.5">
                                    <label class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-xl hover:bg-brand-soft">
                                        <input type="radio" name="correct_option" value="{{ $i }}" @checked($correctOption === $i) required aria-label="L'opzione {{ $letter }} è quella corretta">
                                    </label>
                                    <x-ui.input name="options[]" value="{{ $texts[$i] ?? '' }}" maxlength="500" :required="$i < 2" aria-label="Opzione {{ $letter }}{{ $i < 2 ? '' : ' (facoltativa)' }}" placeholder="{{ $i < 2 ? '' : 'Facoltativa' }}" />
                                </div>
                            @endfor
                        </div>
                        <x-ui.field-error name="options" />
                        <x-ui.field-error name="correct_option" />
                    </fieldset>
                @else
                    <x-ui.label title="Soluzione di riferimento">
                        <x-ui.textarea name="correct_answer" rows="3" maxlength="1000" required>{{ old('correct_answer', $question->correct_answer) }}</x-ui.textarea>
                        <x-ui.field-error name="correct_answer" />
                    </x-ui.label>
                @endif

                <x-ui.label title="Spiegazione (facoltativa)">
                    <x-ui.textarea name="explanation" rows="2" maxlength="1000">{{ old('explanation', $question->explanation) }}</x-ui.textarea>
                    <x-ui.field-error name="explanation" />
                </x-ui.label>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Salva la correzione</x-ui.button>
                    <x-ui.button variant="secondary" :href="$back">Annulla</x-ui.button>
                </div>
            </form>
        </x-ui.panel>
    </div>
@endsection
