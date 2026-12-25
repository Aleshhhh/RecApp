<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Events\UserLoggedIn;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\DegreeProgram;
use App\Models\StudentAcademicYear;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Materials\EnrollmentService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class RegistrationService
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
    ) {}

    /**
     * @return Collection<int, DegreeProgram>
     */
    public function activeDegreePrograms(): Collection
    {
        return DegreeProgram::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'department', 'duration_years']);
    }

    /**
     * @param  Collection<int, DegreeProgram>  $degreePrograms
     * @return array<int, list<array{id: int, code: string, name: string, credits: int, year_of_study: int, semester: int}>>
     */
    public function coursesByDegreeProgram(Collection $degreePrograms): array
    {
        $programIds = array_map(
            static fn (mixed $id): int => (int) $id,
            $degreePrograms->pluck('id')->all(),
        );

        if ($programIds === []) {
            return [];
        }

        /** @var array<int, list<array{id: int, code: string, name: string, credits: int, year_of_study: int, semester: int}>> $grouped */
        $grouped = [];
        foreach ($programIds as $programId) {
            $grouped[$programId] = [];
        }

        $courses = Course::query()
            ->active()
            ->notArchived()
            ->with('degreePrograms:id')
            ->where(static function (Builder $query) use ($programIds): void {
                $query->whereIn('courses.degree_program_id', $programIds)
                    ->orWhereHas('degreePrograms', static function (Builder $pivotQuery) use ($programIds): void {
                        $pivotQuery->whereIn('degree_programs.id', $programIds);
                    });
            })
            ->orderBy('year_of_study')
            ->orderBy('semester')
            ->orderBy('name')
            ->get(['id', 'degree_program_id', 'code', 'name', 'credits', 'year_of_study', 'semester']);

        /** @var array<string, int> $yearOverrides */
        $yearOverrides = [];
        $overrideRows = DB::table('course_program_years')
            ->whereIn('degree_program_id', $programIds)
            ->get(['course_id', 'degree_program_id', 'year_of_study']);

        foreach ($overrideRows as $row) {
            if (is_numeric($row->course_id) && is_numeric($row->degree_program_id) && is_numeric($row->year_of_study)) {
                $yearOverrides[((int) $row->degree_program_id).':'.((int) $row->course_id)] = (int) $row->year_of_study;
            }
        }

        foreach ($courses as $course) {
            $attachedProgramIds = array_map(
                static fn (mixed $id): int => (int) $id,
                $course->degreePrograms->pluck('id')->all(),
            );
            $attachedProgramIds[] = $course->degree_program_id;
            $uniqueProgramIds = array_values(array_unique($attachedProgramIds));

            foreach ($uniqueProgramIds as $programId) {
                if (array_key_exists($programId, $grouped)) {
                    $overrideKey = $programId.':'.$course->id;
                    $grouped[$programId][] = [
                        'id' => $course->id,
                        'code' => $course->code,
                        'name' => $course->name,
                        'credits' => $course->credits,
                        'year_of_study' => $yearOverrides[$overrideKey] ?? $course->year_of_study,
                        'semester' => $course->semester,
                    ];
                }
            }
        }

        foreach ($grouped as $programId => $items) {
            usort($items, static fn (array $a, array $b): int => [$a['year_of_study'], $a['semester'], $a['name']] <=> [$b['year_of_study'], $b['semester'], $b['name']]);
            $grouped[$programId] = $items;
        }

        return $grouped;
    }

    /**
     * @param  array{
     *     first: string,
     *     last: string,
     *     username: string,
     *     email: string,
     *     password: string,
     *     degree_program_id: int|string,
     *     year_of_study: int|string,
     *     previous_course_ids?: list<int|string>,
     *     enrollment_year?: int|string|null,
     *     matriculation_number?: string|null
     * }  $data
     */
    public function register(array $data, ?string $ipAddress = null, ?string $userAgent = null): User
    {
        $user = DB::transaction(function () use ($data, $ipAddress, $userAgent): User {
            $degreeProgram = DegreeProgram::query()
                ->active()
                ->findOrFail((int) $data['degree_program_id']);

            $yearOfStudy = (int) $data['year_of_study'];
            $previousCourseIds = array_values(array_unique(array_map(
                static fn (int|string $id): int => (int) $id,
                $data['previous_course_ids'] ?? [],
            )));

            $user = User::query()->create([
                'name' => trim($data['first'].' '.$data['last']),
                'username' => $data['username'],
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'role' => UserRole::Student,
                'is_active' => true,
            ]);

            $studentProfile = StudentProfile::query()->create([
                'user_id' => $user->id,
                'degree_program_id' => $degreeProgram->id,
                'enrollment_year' => isset($data['enrollment_year']) && $data['enrollment_year'] !== ''
                    ? (int) $data['enrollment_year']
                    : AcademicYearResolver::enrollmentYearForStudyYear($yearOfStudy),
                'matriculation_number' => $data['matriculation_number'] ?? null,
            ]);

            StudentAcademicYear::query()->create([
                'student_profile_id' => $studentProfile->id,
                'year_of_study' => $yearOfStudy,
            ]);

            $enrolledCoursesCount = $this->enrollmentService->enrollInDegreeProgramCourses(
                $user,
                $degreeProgram,
                $yearOfStudy,
                $previousCourseIds,
            );

            AccessLog::query()->create([
                'user_id' => $user->id,
                'email' => $user->email,
                'status' => AccessStatus::Allowed,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            SystemEventLog::query()->create([
                'actor_user_id' => $user->id,
                'event_type' => 'identity.registered',
                'level' => 'info',
                'description' => sprintf('Nuovo studente registrato nel CdL [%s] (%d° anno).', $degreeProgram->name, $yearOfStudy),
                'context' => [
                    'degree_program_id' => $degreeProgram->id,
                    'year_of_study' => $yearOfStudy,
                    'previous_course_ids_count' => count($previousCourseIds),
                    'auto_enrolled_courses_count' => $enrolledCoursesCount,
                ],
                'ip_address' => $ipAddress,
            ]);

            return $user;
        });

        return $user;
    }

    public function recordInitialLogin(User $user, ?string $ipAddress = null): void
    {
        UserLoggedIn::dispatch($user->id, new DateTimeImmutable, $ipAddress);
    }
}
