<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Enums\FileFormat;
use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\StoredFile;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreStudyPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $courseId = $this->input('course_id');

        if (! $user instanceof User) {
            return false;
        }

        if (! is_numeric($courseId)) {
            return $user->is_active;
        }

        $course = Course::query()->active()->with('archive')->find((int) $courseId);

        if ($course === null) {
            return $user->is_active;
        }

        return $user->can('create', [StudyPlan::class, $course]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $courseId = is_numeric($this->input('course_id')) ? (int) $this->input('course_id') : 0;

        return [
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'spaced_retrieval_enabled' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.material_id' => [
                'required',
                'integer',
                Rule::exists('materials', 'id')->where('course_id', $courseId)
                    ->where(static fn (Builder $query): Builder => $query->whereIn('stored_file_id', StoredFile::query()->ofFormat(FileFormat::Pdf)->select('id'))),
            ],
            'items.*.title' => ['nullable', 'string', 'max:180'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
            'items.*.quiz' => ['nullable', 'array'],
            'items.*.quiz.title' => ['required_with:items.*.quiz', 'string', 'max:180'],
            'items.*.quiz.description' => ['nullable', 'string', 'max:1000'],
            'items.*.quiz.pass_threshold_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'items.*.quiz.questions' => ['required_with:items.*.quiz', 'array', 'min:1', 'max:50'],
            'items.*.quiz.questions.*.type' => ['required', 'string', Rule::enum(QuestionType::class)],
            'items.*.quiz.questions.*.prompt' => ['required', 'string', 'max:1000'],
            'items.*.quiz.questions.*.options' => ['nullable', 'array'],
            'items.*.quiz.questions.*.options.*' => ['nullable', 'string', 'max:500'],
            'items.*.quiz.questions.*.correct_answer' => ['required', 'string', 'max:1000'],
            'items.*.quiz.questions.*.explanation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $items = $this->input('items');
                if (! is_array($items)) {
                    return;
                }

                foreach ($items as $itemIndex => $item) {
                    $questions = is_array($item) && isset($item['quiz']) && is_array($item['quiz']) && isset($item['quiz']['questions']) && is_array($item['quiz']['questions'])
                        ? $item['quiz']['questions']
                        : [];

                    foreach ($questions as $qIndex => $question) {
                        if (! is_array($question) || ($question['type'] ?? null) !== QuestionType::MultipleChoice->value) {
                            continue;
                        }

                        $rawOptions = is_array($question['options'] ?? null) ? $question['options'] : [];
                        $options = [];
                        foreach ($rawOptions as $opt) {
                            if (is_string($opt) && trim($opt) !== '' && ! in_array(trim($opt), $options, true)) {
                                $options[] = trim($opt);
                            }
                        }

                        if (count($options) < 2) {
                            $validator->errors()->add(
                                "items.{$itemIndex}.quiz.questions.{$qIndex}.options",
                                'Ogni domanda a risposta multipla deve avere almeno 2 opzioni distinte.',
                            );

                            continue;
                        }

                        $correct = is_string($question['correct_answer'] ?? null) ? trim($question['correct_answer']) : '';
                        if ($correct !== '' && ! in_array($correct, $options, true)) {
                            $validator->errors()->add(
                                "items.{$itemIndex}.quiz.questions.{$qIndex}.correct_answer",
                                'La risposta corretta deve corrispondere esattamente a una delle opzioni indicate.',
                            );
                        }
                    }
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
            'course_id.required' => 'Seleziona l\'insegnamento per questo piano di studio.',
            'course_id.exists' => 'L\'insegnamento selezionato non è valido o non è attivo.',
            'title.required' => 'Il titolo del piano di studio è obbligatorio.',
            'title.max' => 'Il titolo non può superare i 180 caratteri.',
            'items.required' => 'Inserisci almeno un materiale nel piano di studio.',
            'items.min' => 'Il piano di studio deve contenere almeno un materiale.',
            'items.*.material_id.required' => 'Ogni elemento del piano deve fare riferimento a un materiale didattico.',
            'items.*.material_id.exists' => 'Scegli solo materiali PDF di questo insegnamento.',
            'items.*.quiz.title.required_with' => 'Inserisci il titolo del quiz associato al materiale.',
            'items.*.quiz.questions.required_with' => 'Ogni quiz deve contenere almeno una domanda.',
        ];
    }
}
