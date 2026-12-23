<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudyPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $courseId = $this->input('course_id');

        if (! $user instanceof User || ! is_numeric($courseId)) {
            return false;
        }

        $course = Course::query()->active()->find((int) $courseId);

        if ($course === null) {
            return true;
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
                Rule::exists('materials', 'id')->where('course_id', $courseId),
            ],
            'items.*.title' => ['nullable', 'string', 'max:180'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
            'items.*.quiz' => ['nullable', 'array'],
            'items.*.quiz.title' => ['required_with:items.*.quiz', 'string', 'max:180'],
            'items.*.quiz.description' => ['nullable', 'string', 'max:1000'],
            'items.*.quiz.pass_threshold_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'items.*.quiz.questions' => ['required_with:items.*.quiz', 'array', 'min:1', 'max:50'],
            'items.*.quiz.questions.*.type' => ['required', 'string', Rule::in(array_column(QuestionType::cases(), 'value'))],
            'items.*.quiz.questions.*.prompt' => ['required', 'string', 'max:1000'],
            'items.*.quiz.questions.*.options' => ['nullable', 'array'],
            'items.*.quiz.questions.*.options.*' => ['string', 'max:500'],
            'items.*.quiz.questions.*.correct_answer' => ['required', 'string', 'max:1000'],
            'items.*.quiz.questions.*.explanation' => ['nullable', 'string', 'max:1000'],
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
            'items.*.material_id.exists' => 'Uno o più materiali selezionati non appartengono a questo insegnamento.',
            'items.*.quiz.title.required_with' => 'Inserisci il titolo del quiz associato al materiale.',
            'items.*.quiz.questions.required_with' => 'Ogni quiz deve contenere almeno una domanda.',
        ];
    }
}
