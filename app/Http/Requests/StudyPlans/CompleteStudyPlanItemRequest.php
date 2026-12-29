<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Contracts\FileStorageContract;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class CompleteStudyPlanItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $studyPlan = $this->route('studyPlan');

        return $user instanceof User
            && $studyPlan instanceof StudyPlan
            && $user->can('view', $studyPlan);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:'.FileStorageContract::MAX_PAGES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'page.integer' => 'Il numero di pagina deve essere un valore intero.',
            'page.min' => 'Il numero di pagina deve essere almeno 1.',
            'page.max' => 'Il numero di pagina non è valido.',
        ];
    }
}
