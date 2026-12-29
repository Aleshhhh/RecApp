<?php

declare(strict_types=1);

namespace App\Http\Controllers\Materials;

use App\Enums\MaterialType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Materials\DeleteMaterialRequest;
use App\Http\Requests\Materials\SearchMaterialsRequest;
use App\Http\Requests\Materials\StoreMaterialRequest;
use App\Models\Course;
use App\Models\Material;
use App\Services\Materials\MaterialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

final class MaterialController extends Controller
{
    public function __construct(
        private readonly MaterialService $materialService,
    ) {}

    public function index(SearchMaterialsRequest $request): View|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $filters = $request->toFilters($user);
        $courseId = $filters['course_id'];
        $mine = $filters['author_id'] !== null;

        $courses = $this->materialService->accessibleCourses($user);
        $accessibleCourseIds = $courses->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        if ($courseId !== null) {
            if (! in_array($courseId, $accessibleCourseIds, true)) {
                abort(403, 'Non sei iscritto al corso selezionato.');
            }
            $scopedCourseIds = [$courseId];
        } else {
            $scopedCourseIds = $accessibleCourseIds;
        }

        $materials = $this->materialService->search($user, $filters, preResolvedCourseIds: $scopedCourseIds);
        $academicYears = $this->materialService->distinctAcademicYears($user, $courseId, preResolvedCourseIds: $scopedCourseIds);

        if ($request->expectsJson()) {
            return response()->json([
                'materials' => $materials->items(),
                'meta' => [
                    'current_page' => $materials->currentPage(),
                    'last_page' => $materials->lastPage(),
                    'total' => $materials->total(),
                ],
                'academic_years' => $academicYears,
            ]);
        }

        $uploadableCourses = $courses->filter(static fn (Course $course): bool => ! $course->isArchived())->values();

        return view('materials.index', [
            'user' => $user,
            'courses' => $courses,
            'uploadableCourses' => $uploadableCourses,
            'materials' => $materials,
            'materialTypes' => MaterialType::cases(),
            'academicYears' => $academicYears,
            'filters' => [
                'course' => $courseId,
                'type' => $filters['type'] ?? '',
                'academic_year' => $filters['academic_year'] ?? '',
                'q' => $filters['q'] ?? '',
                'author' => $filters['author'] ?? '',
                'mine' => $mine,
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
                'min_rating' => $filters['min_rating'] ?? null,
                'sort' => $filters['sort'],
            ],
        ]);
    }

    public function store(StoreMaterialRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{course_id: int|string, title: string, description?: string|null, type: string, academic_year: string, from?: string|null} $validated */
        $validated = $request->validated();
        $course = Course::query()->findOrFail((int) $validated['course_id']);

        Gate::authorize('create', [Material::class, $course]);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $material = $this->materialService->upload(
            uploader: $user,
            course: $course,
            attributes: [
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'type' => $validated['type'],
                'academic_year' => $validated['academic_year'],
            ],
            file: $file,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $material->id,
                'course_id' => $material->course_id,
                'stored_file_id' => $material->stored_file_id,
                'title' => $material->title,
                'type' => $material->type->value,
                'academic_year' => $material->academic_year,
                'format' => $material->storedFile?->format->value,
            ], 201);
        }

        $redirect = ($validated['from'] ?? null) === 'study-plans'
            ? redirect()->route('study-plans.index')
            : redirect()->route('materials.subject', ['course' => $course, 'tab' => 'materials']);

        return $redirect->with('success', 'Materiale didattico caricato con successo!');
    }

    public function download(Request $request, Material $material): RedirectResponse|JsonResponse
    {
        Gate::authorize('download', $material);

        $download = $this->materialService->downloadUrl($material);

        if ($request->expectsJson()) {
            return response()->json($download);
        }

        return redirect()->away($download['url']);
    }

    public function destroy(DeleteMaterialRequest $request, Material $material): RedirectResponse|JsonResponse
    {
        $courseId = $material->course_id;
        $this->materialService->delete($material);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()
            ->route('materials.subject', ['course' => $courseId, 'tab' => 'materials'])
            ->with('success', 'Materiale didattico eliminato.');
    }
}
