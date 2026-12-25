<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Models\Material;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GenerateAiQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User || ! $user->is_active) {
            return false;
        }

        $materialId = $this->input('material_id');

        if (! is_numeric($materialId)) {
            return true;
        }

        $material = Material::query()->with('course.archive')->find((int) $materialId);

        if ($material === null) {
            return true;
        }

        return $user->can('view', $material)
            && $material->course !== null
            && $user->can('create', [StudyPlan::class, $material->course]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'question_count' => ['nullable', 'integer', 'min:1', 'max:15'],
            'difficulty' => ['nullable', 'string', Rule::in(['base', 'intermedio', 'avanzato'])],
            'include_open_ended' => ['nullable', 'boolean'],
            'focus_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'material_id.required' => 'Seleziona un materiale didattico prima di generare le domande con AI.',
            'material_id.exists' => 'Il materiale selezionato non è disponibile.',
            'question_count.integer' => 'Il numero di domande deve essere un numero intero.',
            'question_count.min' => 'Genera almeno 1 domanda.',
            'question_count.max' => 'Puoi generare al massimo 15 domande per volta.',
            'difficulty.in' => 'La difficoltà selezionata non è valida.',
            'focus_notes.max' => 'Le indicazioni opzionali non possono superare i 2000 caratteri.',
        ];
    }
}
