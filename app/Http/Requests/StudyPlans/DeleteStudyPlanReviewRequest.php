<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Models\StudyPlan;
use App\Models\StudyPlanReview;
use App\Models\User;
use App\Services\StudyPlans\StudyPlanReviewService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class DeleteStudyPlanReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $studyPlan = $this->route('studyPlan');
        $review = $this->route('review');

        if (! $user instanceof User || ! $studyPlan instanceof StudyPlan || ! $review instanceof StudyPlanReview) {
            return false;
        }

        $canonical = app(StudyPlanReviewService::class)->canonicalPlan($studyPlan);
        if ($review->study_plan_id !== $canonical->id) {
            return false;
        }

        return Gate::forUser($user)->allows('delete', $review);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
