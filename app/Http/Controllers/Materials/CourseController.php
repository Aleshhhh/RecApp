<?php

declare(strict_types=1);

namespace App\Http\Controllers\Materials;

use App\Enums\MaterialType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Materials\EnrollCourseRequest;
use App\Http\Requests\Materials\IndexCoursesRequest;
use App\Http\Requests\Materials\SearchMaterialsRequest;
use App\Http\Requests\Materials\UnenrollCourseRequest;
use App\Models\Course;
use App\Services\Materials\CourseCatalogService;
use App\Services\Materials\MaterialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;

final class CourseController extends Controller
{
    private const int COURSES_PER_PAGE = 24;

    public function __construct(
        private readonly CourseCatalogService $catalogService,
        private readonly MaterialService $materialService,
    ) {}

    public function index(IndexCoursesRequest $request): View|JsonResponse
    {
        $user = $this->authenticatedUser($request);

        $rawDegreeProgram = $request->validated('degree_program');
        $degreeProgramId = is_numeric($rawDegreeProgram) ? (int) $rawDegreeProgram : null;
        $rawSearch = $request->validated('q');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $rawScope = $request->validated('scope');
        $requestedScope = is_string($rawScope) && in_array($rawScope, ['enrolled', 'all', 'archived'], true)
            ? $rawScope
            : null;

        $catalog = $this->catalogService->catalogForUser(
            user: $user,
            degreeProgramId: $degreeProgramId,
            search: $search,
            scope: $requestedScope,
        );
        $scope = $catalog['scope'];

        if ($request->expectsJson()) {
            return response()->json([
                'scope' => $scope,
                'enrolled_course_ids' => $catalog['enrolled_course_ids'],
                'elective_course_ids' => $catalog['elective_course_ids'],
                'user_degree_program_id' => $catalog['user_degree_program_id'],
                'degree_programs' => $catalog['degree_programs'],
                'courses' => $catalog['courses'],
            ]);
        }

        // ponytail: the service has already loaded every course (252 today); move the pages into its query if they become thousands.
        $page = LengthAwarePaginator::resolveCurrentPage();
        $courses = new LengthAwarePaginator(
            $catalog['courses']->forPage($page, self::COURSES_PER_PAGE),
            $catalog['courses']->count(),
            self::COURSES_PER_PAGE,
            $page,
            ['path' => $request->url()],
        );

        return view('materials.subjects', [
            'degreePrograms' => $catalog['degree_programs'],
            'courses' => $courses->withQueryString(),
            'enrolledCourseIds' => $catalog['enrolled_course_ids'],
            'electiveCourseIds' => $catalog['elective_course_ids'],
            'leavableCourseIds' => $catalog['leavable_course_ids'],
            'userDegreeProgramId' => $catalog['user_degree_program_id'],
            'selectedDegreeProgramId' => $degreeProgramId,
            'search' => $search,
            'scope' => $scope,
        ]);
    }

    public function show(SearchMaterialsRequest $request, Course $course, ?string $tab = null): View|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $activeTab = $tab ?? '';
        $details = $this->catalogService->courseDetails($user, $course);

        $filteredMaterials = null;
        $academicYears = [];
        $materialFilters = [
            'type' => '',
            'academic_year' => '',
            'q' => '',
            'author' => '',
            'date_from' => '',
            'date_to' => '',
            'min_rating' => null,
            'sort' => 'newest',
        ];

        if ($details['can_access_content'] && $activeTab === 'materials') {
            $parsedFilters = $request->toFilters($user, forcedCourseId: $course->id);
            $materialFilters = [
                'type' => $parsedFilters['type'] ?? '',
                'academic_year' => $parsedFilters['academic_year'] ?? '',
                'q' => $parsedFilters['q'] ?? '',
                'author' => $parsedFilters['author'] ?? '',
                'date_from' => $parsedFilters['date_from'] ?? '',
                'date_to' => $parsedFilters['date_to'] ?? '',
                'min_rating' => $parsedFilters['min_rating'] ?? null,
                'sort' => $parsedFilters['sort'],
            ];

            $preResolvedCourseIds = [$course->id];
            $filteredMaterials = $this->materialService->search($user, $parsedFilters, preResolvedCourseIds: $preResolvedCourseIds);
            $academicYears = $this->materialService->distinctAcademicYears($user, $course->id, preResolvedCourseIds: $preResolvedCourseIds);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'tab' => $activeTab,
                'course' => $details['course'],
                'is_enrolled' => $details['is_enrolled'],
                'is_elective' => $details['is_elective'],
                'is_archived' => $details['is_archived'],
                'can_access_content' => $details['can_access_content'],
                'recent_materials' => $filteredMaterials !== null ? $filteredMaterials->items() : $details['recent_materials'],
                'study_plans' => $details['study_plans']->items(),
                'recent_threads' => $details['recent_threads']->items(),
            ]);
        }

        return view('materials.subject', [
            'user' => $user,
            'course' => $details['course'],
            'isEnrolled' => $details['is_enrolled'],
            'isElective' => $details['is_elective'],
            'canLeave' => $details['can_leave'],
            'isArchived' => $details['is_archived'],
            'canAccessContent' => $details['can_access_content'],
            'userDegreeProgramId' => $details['user_degree_program_id'],
            'recentMaterials' => $details['recent_materials'],
            'filteredMaterials' => $filteredMaterials,
            'materialTypes' => MaterialType::cases(),
            'academicYears' => $academicYears,
            'materialFilters' => $materialFilters,
            'studyPlans' => $details['study_plans'],
            'recentThreads' => $details['recent_threads'],
            'activeTab' => $activeTab,
        ]);
    }

    public function enroll(EnrollCourseRequest $request, Course $course): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $enrollment = $this->catalogService->enrollInCourse($user, $course);

        if ($request->expectsJson()) {
            return response()->json([
                'course_id' => $course->id,
                'is_elective' => $enrollment->is_elective,
                'newly_enrolled' => $enrollment->wasRecentlyCreated,
            ], $enrollment->wasRecentlyCreated ? 201 : 200);
        }

        $message = $enrollment->wasRecentlyCreated
            ? ($enrollment->is_elective
                ? 'Iscrizione completata! Il corso è stato aggiunto come esame a scelta.'
                : 'Iscrizione all\'insegnamento completata!')
            : 'Risulti già iscritto a questo insegnamento.';

        return redirect()
            ->route('materials.subject', $course)
            ->with('success', $message);
    }

    public function unenroll(UnenrollCourseRequest $request, Course $course): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $this->catalogService->leaveCourse($user, $course);

        if ($request->expectsJson()) {
            return response()->json([
                'course_id' => $course->id,
                'unenrolled' => true,
            ]);
        }

        return redirect()
            ->route('materials.subjects', ['scope' => 'enrolled'])
            ->with('success', 'Disiscrizione completata.');
    }
}
