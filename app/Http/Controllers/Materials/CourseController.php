<?php

declare(strict_types=1);

namespace App\Http\Controllers\Materials;

use App\Enums\MaterialType;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\Materials\CourseCatalogService;
use App\Services\Materials\MaterialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CourseController extends Controller
{
    public function __construct(
        private readonly CourseCatalogService $catalogService,
        private readonly MaterialService $materialService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $degreeProgramId = is_numeric($request->query('degree_program'))
            ? (int) $request->query('degree_program')
            : null;
        $rawSearch = $request->query('q', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $rawScope = $request->query('scope');

        $catalogProbe = $this->catalogService->catalogForUser($user);
        $defaultScope = $catalogProbe['enrolled_course_ids'] !== [] ? 'enrolled' : 'all';
        $scope = is_string($rawScope) && in_array($rawScope, ['enrolled', 'all'], true)
            ? $rawScope
            : $defaultScope;

        $catalog = $this->catalogService->catalogForUser(
            user: $user,
            degreeProgramId: $degreeProgramId,
            search: $search,
            onlyEnrolled: $scope === 'enrolled',
        );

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

        return view('materials.subjects', [
            'degreePrograms' => $catalog['degree_programs'],
            'courses' => $catalog['courses'],
            'enrolledCourseIds' => $catalog['enrolled_course_ids'],
            'electiveCourseIds' => $catalog['elective_course_ids'],
            'userDegreeProgramId' => $catalog['user_degree_program_id'],
            'selectedDegreeProgramId' => $degreeProgramId,
            'search' => $search,
            'scope' => $scope,
        ]);
    }

    public function show(Request $request, Course $course, ?string $tab = null): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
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
            'sort' => 'newest',
        ];

        if ($details['can_access_content'] && $activeTab === 'materials') {
            $rawType = $request->query('type');
            $rawYear = $request->query('academic_year');
            $rawQuery = $request->query('q');
            $rawAuthor = $request->query('author');
            $rawDateFrom = $request->query('date_from');
            $rawDateTo = $request->query('date_to');
            $rawSort = $request->query('sort', 'newest');

            $materialFilters = [
                'type' => is_string($rawType) ? $rawType : '',
                'academic_year' => is_string($rawYear) ? $rawYear : '',
                'q' => is_string($rawQuery) ? $rawQuery : '',
                'author' => is_string($rawAuthor) ? $rawAuthor : '',
                'date_from' => is_string($rawDateFrom) ? $rawDateFrom : '',
                'date_to' => is_string($rawDateTo) ? $rawDateTo : '',
                'sort' => is_string($rawSort) ? $rawSort : 'newest',
            ];

            $filteredMaterials = $this->materialService->search($user, [
                'course_id' => $course->id,
                ...$materialFilters,
            ]);
            $academicYears = $this->materialService->distinctAcademicYears($user, $course->id);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'tab' => $activeTab,
                'course' => $details['course'],
                'is_enrolled' => $details['is_enrolled'],
                'is_elective' => $details['is_elective'],
                'can_access_content' => $details['can_access_content'],
                'recent_materials' => $filteredMaterials !== null ? $filteredMaterials->items() : $details['recent_materials'],
                'public_plans' => $details['public_plans'],
                'recent_threads' => $details['recent_threads'],
            ]);
        }

        return view('materials.subject', [
            'user' => $user,
            'course' => $details['course'],
            'isEnrolled' => $details['is_enrolled'],
            'isElective' => $details['is_elective'],
            'canAccessContent' => $details['can_access_content'],
            'recentMaterials' => $details['recent_materials'],
            'filteredMaterials' => $filteredMaterials,
            'materialTypes' => MaterialType::cases(),
            'academicYears' => $academicYears,
            'materialFilters' => $materialFilters,
            'publicPlans' => $details['public_plans'],
            'recentThreads' => $details['recent_threads'],
            'activeTab' => $activeTab,
        ]);
    }

    public function enroll(Request $request, Course $course): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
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

    public function unenroll(Request $request, Course $course): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->catalogService->unenrollFromElective($user, $course);

        if ($request->expectsJson()) {
            return response()->json([
                'course_id' => $course->id,
                'unenrolled' => true,
            ]);
        }

        return redirect()
            ->route('materials.subjects', ['scope' => 'enrolled'])
            ->with('success', 'Disiscrizione dall\'esame a scelta completata.');
    }
}
