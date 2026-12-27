<?php

declare(strict_types=1);

namespace App\Policies;

use App\Contracts\EnrollmentCheckerContract;
use App\Models\Course;
use App\Models\Thread;
use App\Models\User;

final class ThreadPolicy
{
    public function __construct(
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Thread $thread): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->enrollmentChecker->isEnrolled($user->id, $thread->course_id);
    }

    public function create(User $user, ?Course $course = null): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($course !== null && $course->isArchived()) {
            return false;
        }

        if ($user->isAdmin() || $course === null) {
            return true;
        }

        return $this->enrollmentChecker->isEnrolled($user->id, $course->id);
    }

    public function reply(User $user, Thread $thread): bool
    {
        $thread->loadMissing('course.archive');

        if ($thread->course !== null && $thread->course->isArchived()) {
            return false;
        }

        return $this->view($user, $thread) && $thread->isOpen();
    }

    public function close(User $user, Thread $thread): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $thread->loadMissing('course.archive');

        if ($thread->course !== null && $thread->course->isArchived()) {
            return false;
        }

        return $user->isAdmin() || $thread->author_id === $user->id;
    }

    public function markCorrectReply(User $user, Thread $thread): bool
    {
        $thread->loadMissing('course.archive');

        if ($thread->course !== null && $thread->course->isArchived()) {
            return false;
        }

        return $user->is_active
            && $thread->author_id === $user->id
            && $thread->acceptsSolution();
    }
}
