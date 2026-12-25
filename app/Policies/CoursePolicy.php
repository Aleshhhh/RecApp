<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

final class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Course $course): bool
    {
        return $user->is_active;
    }

    public function enroll(User $user, Course $course): bool
    {
        return $user->is_active;
    }

    public function unenroll(User $user, Course $course): bool
    {
        return $user->is_active;
    }

    public function archive(User $user, Course $course): bool
    {
        return $user->isAdmin() && $user->is_active;
    }

    public function unarchive(User $user, Course $course): bool
    {
        return $user->isAdmin() && $user->is_active;
    }
}
