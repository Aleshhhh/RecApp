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
     * Enroll a user in active, non-archived courses belonging to a degree program atomically.
     *
     * When $yearOfStudy is provided, enrolls automatically only in courses of that year
     * plus any explicitly selected $previousYearCourseIds from earlier years (< $yearOfStudy)
     * belonging to the same degree program.
     *
     * @param  list<int>  $previousYearCourseIds
     */
    public function enrollInDegreeProgramCourses(
        User $user,
        DegreeProgram $degreeProgram,
        ?int $yearOfStudy = null,
        array $previousYearCourseIds = [],
    ): int {
        return DB::transaction(function () use ($user, $degreeProgram, $yearOfStudy, $previousYearCourseIds): int {
            $query = Course::query()
                ->active()
                ->notArchived();

            if ($yearOfStudy !== null) {
                $query->forDegreeProgramYear($degreeProgram->id, $yearOfStudy);
            } else {
                $query->forDegreeProgram($degreeProgram->id);
            }

            $courseIds = array_map(
                static fn (mixed $id): int => (int) $id,
                $query->pluck('id')->all(),
            );

            if ($yearOfStudy !== null && $yearOfStudy > 1 && $previousYearCourseIds !== []) {
                $validPreviousIds = array_map(
                    static fn (mixed $id): int => (int) $id,
                    Course::query()
                        ->active()
                        ->notArchived()
                        ->forDegreeProgramYear($degreeProgram->id, $yearOfStudy, '<')
                        ->whereIn('id', $previousYearCourseIds)
                        ->pluck('id')
                        ->all(),
                );

                $courseIds = array_values(array_unique([...$courseIds, ...$validPreviousIds]));
            }

            if ($courseIds === []) {
                return 0;
            }

            $now = now();
            $rows = [];
            foreach ($courseIds as $courseId) {
                $rows[] = [
                    'user_id' => $user->id,
                    'course_id' => $courseId,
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
