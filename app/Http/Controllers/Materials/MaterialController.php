<?php

declare(strict_types=1);

namespace App\Http\Controllers\Materials;

use App\Http\Controllers\Controller;
use App\Http\Requests\Materials\StoreMaterialRequest;
use App\Models\Course;
use App\Models\Material;
use App\Models\User;
use App\Services\Materials\MaterialService;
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
