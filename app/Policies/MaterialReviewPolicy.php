<?php

declare(strict_types=1);

namespace App\Policies;

use App\Contracts\EnrollmentCheckerContract;
use App\Models\Material;
use App\Models\MaterialReview;
use App\Models\User;

final class MaterialReviewPolicy
{
    public function __construct(
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    public function create(User $user, Material $material): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $material->loadMissing('course.archive');

        if ($material->course !== null && $material->course->isArchived()) {
            return false;
        }

        if ($material->author_id === $user->id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->enrollmentChecker->isEnrolled($user->id, $material->course_id);
    }

    public function delete(User $user, MaterialReview $review): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $review->loadMissing('material.course.archive');
        $course = $review->material?->course;

        if ($course !== null && $course->isArchived()) {
            return false;
        }

        return $user->isAdmin() || $review->user_id === $user->id;
    }
}
