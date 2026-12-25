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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
                'user_degree_program_id' => $userDegreeProgramId,
            ];
        }

        $query = Course::query()
            ->active()
            ->with(['degreeProgram', 'degreePrograms', 'archive'])
            ->withCount(['materials', 'studyPlans', 'threads', 'enrollments']);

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
            $pattern = '%'.$trimmedSearch.'%';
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
    public function unenrollFromElective(User $user, Course $course): void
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

        if (! $enrollment->is_elective) {
            throw ValidationException::withMessages([
                'course' => 'Non puoi disiscriverti da un insegnamento obbligatorio del tuo Corso di Laurea.',
            ]);
        }

        $this->enrollmentService->unenroll($user, $course);
    }

    /**
     * @return array{
     *     course: Course,
     *     is_enrolled: bool,
     *     is_elective: bool,
     *     is_archived: bool,
     *     can_access_content: bool,
     *     user_degree_program_id: int|null,
     *     recent_materials: Collection<int, Material>,
     *     public_plans: Collection<int, StudyPlan>,
     *     recent_threads: Collection<int, Thread>
     * }
     */
    public function courseDetails(User $user, Course $course): array
    {
        $course->load(['degreeProgram', 'degreePrograms', 'archive.archivedBy']);
        $course->loadCount(['materials', 'studyPlans', 'threads', 'enrollments']);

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
                'is_archived' => $isArchived,
                'can_access_content' => false,
                'user_degree_program_id' => $userDegreeProgramId,
                'recent_materials' => new Collection,
                'public_plans' => new Collection,
                'recent_threads' => new Collection,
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

        /** @var Collection<int, StudyPlan> $publicPlans */
        $publicPlans = StudyPlan::query()
            ->forCourse($course->id)
            ->visible()
            ->with('author')
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        /** @var Collection<int, Thread> $recentThreads */
        $recentThreads = Thread::query()
            ->forCourse($course->id)
            ->with(['author', 'correctReply'])
            ->withCount('replies')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        return [
            'course' => $course,
            'is_enrolled' => $isEnrolled,
            'is_elective' => $isElective,
            'is_archived' => $isArchived,
            'can_access_content' => true,
            'user_degree_program_id' => $userDegreeProgramId,
            'recent_materials' => $recentMaterials,
            'public_plans' => $publicPlans,
            'recent_threads' => $recentThreads,
        ];
    }
}
