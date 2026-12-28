<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StudyPlan;
use App\Models\StudyPlanReview;
use App\Models\User;
use App\Services\StudyPlans\StudyPlanReviewService;

final class StudyPlanReviewPolicy
{
    public function __construct(
        private readonly StudyPlanReviewService $reviewService,
    ) {}

    public function create(User $user, StudyPlan $studyPlan): bool
    {
        return $this->reviewService->eligibility($user, $studyPlan)['can_review'];
    }

    public function delete(User $user, StudyPlanReview $review): bool
    {
        $review->loadMissing('studyPlan.course.archive');

        if ($review->studyPlan?->course?->isArchived() === true) {
            return false;
        }

        return $user->isAdmin() || $review->user_id === $user->id;
    }
}
