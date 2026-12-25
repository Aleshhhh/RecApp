<?php

declare(strict_types=1);

namespace App\Policies;

use App\Contracts\EnrollmentCheckerContract;
use App\Models\Course;
use App\Models\StudyPlan;
use App\Models\User;

final class StudyPlanPolicy
{
    public function __construct(
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    public function view(User $user, StudyPlan $studyPlan): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin() || $studyPlan->author_id === $user->id) {
            return true;
        }

        return $studyPlan->is_public
            && $this->enrollmentChecker->isEnrolled($user->id, $studyPlan->course_id);
    }

    public function create(User $user, Course $course): bool
    {
        if (! $user->is_active || $course->isArchived()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->enrollmentChecker->isEnrolled($user->id, $course->id);
    }

    public function update(User $user, StudyPlan $studyPlan): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $studyPlan->loadMissing('course.archive');

        if ($studyPlan->course !== null && $studyPlan->course->isArchived()) {
            return false;
        }

        return $user->isAdmin() || $studyPlan->author_id === $user->id;
    }

    public function delete(User $user, StudyPlan $studyPlan): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $studyPlan->loadMissing('course.archive');

        if ($studyPlan->course !== null && $studyPlan->course->isArchived()) {
            return false;
        }

        return $user->isAdmin() || $studyPlan->author_id === $user->id;
    }

    public function clone(User $user, StudyPlan $studyPlan): bool
    {
        if (! $user->is_active || ! $studyPlan->is_public || $studyPlan->author_id === $user->id) {
            return false;
        }

        $studyPlan->loadMissing('course.archive');

        if ($studyPlan->course !== null && $studyPlan->course->isArchived()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->enrollmentChecker->isEnrolled($user->id, $studyPlan->course_id);
    }
}
