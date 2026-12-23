<?php

declare(strict_types=1);

namespace App\Contracts;

interface EnrollmentCheckerContract
{
    public function isEnrolled(int $userId, int $courseId): bool;

    /**
     * @return list<int>
     */
    public function enrolledCourseIds(int $userId): array;
}
