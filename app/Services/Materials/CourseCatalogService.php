<?php

declare(strict_types=1);

namespace App\Services\Materials;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\Thread;
use App\Models\User;
use App\Support\SearchPattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

final class CourseCatalogService
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
    ) {}

    /**
     * @return array{
     *     scope: string,
     *     degree_programs: Collection<int, DegreeProgram>,
     *     courses: Collection<int, Course>,
     *     enrolled_course_ids: list<int>,
     *     elective_course_ids: list<int>,
     *     leavable_course_ids: list<int>,
     *     user_degree_program_id: int|null
     * }
     */
    public function catalogForUser(
        User $user,
        ?int $degreeProgramId = null,
        ?string $search = null,
        ?string $scope = null,
    ): array {
        $degreePrograms = DegreeProgram::query()
            ->active()
            ->orderBy('name')
            ->get();

        /** @var Collection<int, CourseEnrollment> $enrollments */
        $enrollments = CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->get(['course_id', 'is_elective']);

        $enrolledCourseIds = [];
        $electiveCourseIds = [];

        foreach ($enrollments as $enrollment) {
            $enrolledCourseIds[] = $enrollment->course_id;

            if ($enrollment->is_elective) {
                $electiveCourseIds[] = $enrollment->course_id;
            }
        }

        $effectiveScope = in_array($scope, ['enrolled', 'all', 'archived'], true)
            ? $scope
            : ($enrolledCourseIds !== [] ? 'enrolled' : 'all');

        $rawProgramId = StudentProfile::query()
            ->where('user_id', $user->id)
            ->value('degree_program_id');
        $userDegreeProgramId = is_numeric($rawProgramId) ? (int) $rawProgramId : null;

        if ($effectiveScope === 'enrolled' && $enrolledCourseIds === []) {
            return [
                'scope' => $effectiveScope,
                'degree_programs' => $degreePrograms,
                'courses' => new Collection,
                'enrolled_course_ids' => [],
                'elective_course_ids' => [],
                'leavable_course_ids' => [],
                'user_degree_program_id' => $userDegreeProgramId,
            ];
        }

        $query = Course::query()
            ->active()
            ->with(['degreeProgram', 'degreePrograms', 'archive'])
            ->withCount($this->courseCounters($user));

        if ($effectiveScope === 'enrolled') {
            $query->whereIn('id', $enrolledCourseIds);
        } elseif ($effectiveScope === 'archived') {
            $query->archived();
        } else {
            $query->notArchived();
        }

        if ($degreeProgramId !== null) {
            $query->forDegreeProgram($degreeProgramId);
        }

        $trimmedSearch = $search !== null ? trim($search) : '';

        if ($trimmedSearch !== '') {
            $pattern = SearchPattern::contains($trimmedSearch);
            $query->where(static function (Builder $subQuery) use ($pattern): void {
                $subQuery->where('name', 'ilike', $pattern)
                    ->orWhere('code', 'ilike', $pattern)
                    ->orWhere('professor_name', 'ilike', $pattern);
            });
        }

        /** @var Collection<int, Course> $courses */
        $courses = $query
            ->orderBy('year_of_study')
            ->orderBy('semester')
            ->orderBy('name')
            ->get();

        return [
            'scope' => $effectiveScope,
            'degree_programs' => $degreePrograms,
            'courses' => $courses,
            'enrolled_course_ids' => $enrolledCourseIds,
            'elective_course_ids' => $electiveCourseIds,
            'leavable_course_ids' => array_values(array_diff($enrolledCourseIds, $this->compulsoryCourseIds($user))),
            'user_degree_program_id' => $userDegreeProgramId,
        ];
    }

    /**
     * @throws ValidationException
     */
    public function enrollInCourse(User $user, Course $course): CourseEnrollment
    {
        if (! $course->is_active) {
            throw ValidationException::withMessages([
                'course' => 'Questo insegnamento non è attivo e non accetta iscrizioni.',
            ]);
        }

        if ($course->isArchived()) {
            throw ValidationException::withMessages([
                'course' => 'Questo insegnamento è archiviato in sola lettura storica e non consente modifiche alle iscrizioni.',
            ]);
        }

        return $this->enrollmentService->enroll($user, $course);
    }

    /**
     * @throws ValidationException
     */
    public function leaveCourse(User $user, Course $course): void
    {
        if ($course->isArchived()) {
            throw ValidationException::withMessages([
                'course' => 'Questo insegnamento è archiviato in sola lettura storica e non consente modifiche alle iscrizioni.',
            ]);
        }

        $enrollment = CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($enrollment === null) {
            throw ValidationException::withMessages([
                'course' => 'Non risulti iscritto a questo insegnamento.',
            ]);
        }

        if (in_array($course->id, $this->compulsoryCourseIds($user), true)) {
            throw ValidationException::withMessages([
                'course' => 'Non puoi disiscriverti da un insegnamento obbligatorio del tuo anno di corso.',
            ]);
        }

        $this->enrollmentService->unenroll($user, $course);
    }

    /**
     * @return array{
     *     course: Course,
     *     is_enrolled: bool,
     *     is_elective: bool,
     *     can_leave: bool,
     *     is_archived: bool,
     *     can_access_content: bool,
     *     user_degree_program_id: int|null,
     *     recent_materials: Collection<int, Material>,
     *     study_plans: LengthAwarePaginator<int, StudyPlan>,
     *     recent_threads: LengthAwarePaginator<int, Thread>
     * }
     */
    public function courseDetails(User $user, Course $course): array
    {
        $course->load(['degreeProgram', 'degreePrograms', 'archive.archivedBy']);
        $course->loadCount($this->courseCounters($user));

        $isArchived = $course->isArchived();
        $rawProgramId = StudentProfile::query()
            ->where('user_id', $user->id)
            ->value('degree_program_id');
        $userDegreeProgramId = is_numeric($rawProgramId) ? (int) $rawProgramId : null;

        $enrollment = CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        $isEnrolled = $enrollment !== null;
        $isElective = $enrollment->is_elective ?? false;
        $canAccessContent = $user->isAdmin() || $isEnrolled;

        if (! $canAccessContent) {
            return [
                'course' => $course,
                'is_enrolled' => false,
                'is_elective' => false,
                'can_leave' => false,
                'is_archived' => $isArchived,
                'can_access_content' => false,
                'user_degree_program_id' => $userDegreeProgramId,
                'recent_materials' => new Collection,
                'study_plans' => new LengthAwarePaginator([], 0, 12),
                'recent_threads' => new LengthAwarePaginator([], 0, 12),
            ];
        }

        /** @var Collection<int, Material> $recentMaterials */
        $recentMaterials = Material::query()
            ->forCourse($course->id)
            ->with(['author', 'storedFile'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $studyPlans = StudyPlan::query()
            ->forCourse($course->id)
            ->openableBy($user)
            ->with('author')
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        $recentThreads = Thread::query()
            ->forCourse($course->id)
            ->with(['author', 'correctReply'])
            ->withCount('replies')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        return [
            'course' => $course,
            'is_enrolled' => $isEnrolled,
            'is_elective' => $isElective,
            'can_leave' => $isEnrolled && ! $isArchived && ! in_array($course->id, $this->compulsoryCourseIds($user), true),
            'is_archived' => $isArchived,
            'can_access_content' => true,
            'user_degree_program_id' => $userDegreeProgramId,
            'recent_materials' => $recentMaterials,
            'study_plans' => $studyPlans,
            'recent_threads' => $recentThreads,
        ];
    }

    /**
     * Courses of the student's degree program in their current year of study: the only ones they cannot leave.
     *
     * @return list<int>
     */
    private function compulsoryCourseIds(User $user): array
    {
        $profile = StudentProfile::query()->with('academicYear')->where('user_id', $user->id)->first();
        $programId = $profile?->degree_program_id;
        $yearOfStudy = $profile?->academicYear?->year_of_study;

        if ($programId === null || $yearOfStudy === null) {
            return [];
        }

        return array_values(array_map(
            static fn (mixed $id): int => (int) $id,
            Course::query()->forDegreeProgramYear($programId, $yearOfStudy)->pluck('id')->all(),
        ));
    }

    /**
     * Plans are counted only when the viewer can open them: other students' private plans stay invisible.
     *
     * @return array<int|string, mixed>
     */
    private function courseCounters(User $user): array
    {
        return [
            'materials',
            'threads',
            'enrollments',
            'studyPlans' => static function (Builder $plans) use ($user): void {
                /** @var Builder<StudyPlan> $plans */
                $plans->openableBy($user);
            },
        ];
    }
}
