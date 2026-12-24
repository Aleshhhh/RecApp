<?php

declare(strict_types=1);

namespace App\Http\Controllers\Materials;

use App\Enums\MaterialType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Materials\StoreMaterialRequest;
use App\Models\Course;
use App\Models\Material;
use App\Models\User;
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

    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', Material::class);

        /** @var User $user */
        $user = $request->user();

        $courseId = is_numeric($request->query('course')) ? (int) $request->query('course') : null;
        $mine = $request->boolean('mine');
        $rawType = $request->query('type');
        $rawYear = $request->query('academic_year');
        $rawQuery = $request->query('q', $request->query('title'));
        $rawAuthor = $request->query('author');
        $rawDateFrom = $request->query('date_from');
        $rawDateTo = $request->query('date_to');
        $rawSort = $request->query('sort', 'newest');

        $filters = [
            'course_id' => $courseId,
            'type' => is_string($rawType) ? $rawType : null,
            'academic_year' => is_string($rawYear) ? $rawYear : null,
            'q' => is_string($rawQuery) ? $rawQuery : null,
            'author' => is_string($rawAuthor) ? $rawAuthor : null,
            'author_id' => $mine ? $user->id : null,
            'date_from' => is_string($rawDateFrom) ? $rawDateFrom : null,
            'date_to' => is_string($rawDateTo) ? $rawDateTo : null,
            'sort' => is_string($rawSort) ? $rawSort : 'newest',
        ];

        $courses = $this->materialService->accessibleCourses($user);
        $materials = $this->materialService->search($user, $filters);
        $academicYears = $this->materialService->distinctAcademicYears($user, $courseId);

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

        return view('materials.index', [
            'user' => $user,
            'courses' => $courses,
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
                'sort' => $filters['sort'],
            ],
        ]);
    }

    public function store(StoreMaterialRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{course_id: int|string, title: string, description?: string|null, type: string, academic_year: string} $validated */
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
            ], 201);
        }

        return redirect()
            ->route('materials.subject', ['course' => $course, 'tab' => 'materials'])
            ->with('success', 'Materiale didattico caricato con successo!');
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

    public function destroy(Request $request, Material $material): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $material);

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
