<?php

declare(strict_types=1);

namespace App\Policies;

use App\Contracts\EnrollmentCheckerContract;
use App\Models\Course;
use App\Models\Material;
use App\Models\User;

final class MaterialPolicy
{
    public function __construct(
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Material $material): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->enrollmentChecker->isEnrolled($user->id, $material->course_id);
    }

    public function download(User $user, Material $material): bool
    {
        return $this->view($user, $material);
    }

    public function create(User $user, Course $course): bool
    {
        if (! $user->is_active || ! $course->is_active || $course->isArchived()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->enrollmentChecker->isEnrolled($user->id, $course->id);
    }

    public function delete(User $user, Material $material): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $material->loadMissing('course.archive');

        if ($material->course !== null && $material->course->isArchived()) {
            return false;
        }

        return $user->isAdmin() || $material->author_id === $user->id;
    }
}
