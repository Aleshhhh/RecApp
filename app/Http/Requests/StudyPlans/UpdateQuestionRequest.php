<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Models\Question;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $plan = $this->route('studyPlan');

        return $user instanceof User
            && $plan instanceof StudyPlan
            && $user->can('update', $plan);
    }

    /**
     * The type of a question never changes, so it decides which fields are asked.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'max:1000'],
            'explanation' => ['nullable', 'string', 'max:1000'],
            ...($this->isMultipleChoice() ? [
                'options' => ['required', 'array', 'list', 'max:20'],
                'options.*' => ['nullable', 'string', 'max:500'],
                'correct_option' => ['required', 'integer', 'min:0'],
            ] : [
                'correct_answer' => ['required', 'string', 'max:1000'],
            ]),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->isMultipleChoice() || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $options = $this->optionTexts();

                if (count(array_unique(array_filter($options, static fn (string $text): bool => $text !== ''))) < 2) {
                    $validator->errors()->add('options', 'Scrivi almeno 2 opzioni diverse tra loro.');
                } elseif (($options[$this->integer('correct_option')] ?? '') === '') {
                    $validator->errors()->add('correct_option', 'Segna come corretta un\'opzione che ha un testo.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prompt.required' => 'Il testo della domanda è obbligatorio.',
            'prompt.max' => 'La domanda non può superare i 1000 caratteri.',
            'options.*.max' => 'Un\'opzione non può superare i 500 caratteri.',
            'correct_option.required' => 'Segna quale opzione è corretta.',
            'correct_answer.required' => 'Scrivi la soluzione di riferimento.',
            'correct_answer.max' => 'La soluzione non può superare i 1000 caratteri.',
            'explanation.max' => 'La spiegazione non può superare i 1000 caratteri.',
        ];
    }

    /**
     * @return array{prompt: string, options: list<string>|null, correct_answer: string, explanation: string|null}
     */
    public function correction(): array
    {
        $options = $this->isMultipleChoice() ? $this->optionTexts() : null;

        return [
            'prompt' => $this->string('prompt')->toString(),
            'options' => $options,
            'correct_answer' => $options === null
                ? $this->string('correct_answer')->toString()
                : $options[$this->integer('correct_option')],
            'explanation' => $this->filled('explanation') ? $this->string('explanation')->toString() : null,
        ];
    }

    private function isMultipleChoice(): bool
    {
        $question = $this->route('question');

        return $question instanceof Question && $question->isMultipleChoice();
    }

    /**
     * @return list<string>
     */
    private function optionTexts(): array
    {
        return array_map(
            static fn (mixed $text): string => is_string($text) ? trim($text) : '',
            array_values($this->array('options')),
        );
    }
}
