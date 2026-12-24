<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateStudyPlanRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'spaced_retrieval_enabled' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Il titolo del piano di studio è obbligatorio.',
            'title.max' => 'Il titolo non può superare i 180 caratteri.',
        ];
    }
}
