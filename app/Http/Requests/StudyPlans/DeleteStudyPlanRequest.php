<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Models\StudyPlan;
use Illuminate\Foundation\Http\FormRequest;

final class DeleteStudyPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $studyPlan = $this->route('studyPlan');

        return $user !== null && $studyPlan instanceof StudyPlan && $user->can('delete', $studyPlan);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }
}
