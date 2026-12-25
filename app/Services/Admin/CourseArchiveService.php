<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\SystemEventLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CourseArchiveService
{
    /**
     * @throws ValidationException
     */
    public function archive(User $admin, Course $course, ?string $reason = null): CourseArchive
    {
        return DB::transaction(static function () use ($admin, $course, $reason): CourseArchive {
            $lockedCourse = Course::query()
                ->whereKey($course->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (CourseArchive::query()->where('course_id', $lockedCourse->id)->exists()) {
                throw ValidationException::withMessages([
                    'course' => 'Questo insegnamento risulta già archiviato.',
                ]);
            }

            $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

            $archive = CourseArchive::query()->create([
                'course_id' => $lockedCourse->id,
                'archived_by_user_id' => $admin->id,
                'reason' => $cleanReason,
                'archived_at' => now(),
            ]);

            SystemEventLog::query()->create([
                'actor_user_id' => $admin->id,
                'event_type' => 'admin.course_archived',
                'level' => 'warning',
                'description' => sprintf('Insegnamento [%s] archiviato in sola lettura storica.', $lockedCourse->code),
                'context' => [
                    'course_id' => $lockedCourse->id,
                    'course_code' => $lockedCourse->code,
                    'reason' => $cleanReason,
                ],
            ]);

            return $archive->load(['course', 'archivedBy']);
        });
    }

    /**
     * @throws ValidationException
     */
    public function restore(User $admin, Course $course): void
    {
        DB::transaction(static function () use ($admin, $course): void {
            $lockedCourse = Course::query()
                ->whereKey($course->id)
                ->lockForUpdate()
                ->firstOrFail();

            $archive = CourseArchive::query()
                ->where('course_id', $lockedCourse->id)
                ->lockForUpdate()
                ->first();

            if ($archive === null) {
                throw ValidationException::withMessages([
                    'course' => 'Questo insegnamento non risulta archiviato.',
                ]);
            }

            $archive->delete();

            SystemEventLog::query()->create([
                'actor_user_id' => $admin->id,
                'event_type' => 'admin.course_restored',
                'level' => 'info',
                'description' => sprintf('Insegnamento [%s] ripristinato in modalità attiva.', $lockedCourse->code),
                'context' => [
                    'course_id' => $lockedCourse->id,
                    'course_code' => $lockedCourse->code,
                ],
            ]);
        });
    }
}
