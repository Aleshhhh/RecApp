<?php

declare(strict_types=1);

namespace App\Services\Materials;

use App\Contracts\EnrollmentCheckerContract;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EnrollmentService implements EnrollmentCheckerContract
{
    public function isEnrolled(int $userId, int $courseId): bool
    {
        return CourseEnrollment::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->exists();
    }

    /**
     * @return list<int>
     */
    public function enrolledCourseIds(int $userId): array
    {
        $ids = CourseEnrollment::query()
            ->where('user_id', $userId)
            ->orderBy('course_id')
            ->pluck('course_id')
            ->all();

        $result = [];
        foreach ($ids as $id) {
            if (is_int($id) || is_string($id)) {
                $result[] = (int) $id;
            }
        }

        return $result;
    }

    /**
     * Enroll a user in a course (supports electives outside the student's degree program per ADR-002).
     */
    public function enroll(User $user, Course $course, ?bool $isElective = null): CourseEnrollment
    {
        if ($isElective === null) {
            $ownDegreeProgramId = StudentProfile::query()
                ->where('user_id', $user->id)
                ->value('degree_program_id');

            $isElective = $ownDegreeProgramId !== null
                && ! $course->belongsToDegreeProgram((int) $ownDegreeProgramId);
        }

        return CourseEnrollment::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'course_id' => $course->id,
            ],
            [
                'is_elective' => $isElective,
                'enrolled_at' => now(),
            ],
        );
    }

    /**
     * Enroll a user in every active course belonging to a degree program atomically.
     */
    public function enrollInDegreeProgramCourses(User $user, DegreeProgram $degreeProgram): int
    {
        return DB::transaction(function () use ($user, $degreeProgram): int {
            $courseIds = Course::query()
                ->active()
                ->notArchived()
                ->forDegreeProgram($degreeProgram->id)
                ->pluck('id')
                ->all();

            if ($courseIds === []) {
                return 0;
            }

            $now = now();
            $rows = [];
            foreach ($courseIds as $courseId) {
                $rows[] = [
                    'user_id' => $user->id,
                    'course_id' => (int) $courseId,
                    'is_elective' => false,
                    'enrolled_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            return CourseEnrollment::query()->insertOrIgnore($rows);
        });
    }

    public function unenroll(User $user, Course $course): bool
    {
        $deleted = CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->delete();

        return $deleted > 0;
    }
}
