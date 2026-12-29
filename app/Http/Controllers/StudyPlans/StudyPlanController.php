<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudyPlans\CloneStudyPlanRequest;
use App\Http\Requests\StudyPlans\DeleteStudyPlanRequest;
use App\Http\Requests\StudyPlans\StoreStudyPlanRequest;
use App\Http\Requests\StudyPlans\UpdateStudyPlanRequest;
use App\Models\Course;
use App\Models\StudyPlan;
use App\Services\StudyPlans\StudyPlanService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class StudyPlanController extends Controller
{
    public function __construct(
        private readonly StudyPlanService $studyPlanService,
    ) {}

    public function index(Request $request): View
    {
        $user = $this->authenticatedUser($request);

        return view('study-plans.index', [
            'plans' => $this->studyPlanService->openablePlans($user),
            'uploadableCourses' => $this->studyPlanService->uploadableCourses($user),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->authenticatedUser($request);
        $courses = $this->studyPlanService->coursesWithMaterialsForAuthor($user);

        return view('study-plans.editor', [
            'courses' => $courses,
            // Without PDFs there is nothing to put in a plan: start from a course that has some.
            'selectedCourseId' => is_numeric($request->query('course'))
                ? (int) $request->query('course')
                : ($courses->first(static fn (Course $course): bool => $course->materials->isNotEmpty()) ?? $courses->first())?->id,
            'aiQuizEnabled' => (bool) config('services.ai_quiz.enabled', false),
        ]);
    }

    public function store(StoreStudyPlanRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{course_id: int|string, title: string, description?: string|null, spaced_retrieval_enabled?: bool|int|string, is_public?: bool|int|string, items: list<array{material_id: int|string, title?: string|null, notes?: string|null, quiz?: array<string, mixed>|null}>} $validated */
        $validated = $request->validated();

        try {
            $plan = $this->studyPlanService->create($user, $validated);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'items' => $e->getMessage(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $plan->id,
                'title' => $plan->title,
                'url' => route('study-plans.show', $plan),
            ], 201);
        }

        return redirect()
            ->route('study-plans.show', $plan)
            ->with('success', 'Piano di studio creato con successo.');
    }

    public function update(UpdateStudyPlanRequest $request, StudyPlan $studyPlan): RedirectResponse
    {
        /** @var array{title: string, description?: string|null, spaced_retrieval_enabled?: bool|int|string, is_public?: bool|int|string} $validated */
        $validated = $request->validated();

        $this->studyPlanService->update($studyPlan, $validated);

        return redirect()
            ->route('study-plans.show', $studyPlan)
            ->with('success', 'Piano di studio aggiornato con successo.');
    }

    public function destroy(DeleteStudyPlanRequest $request, StudyPlan $studyPlan): RedirectResponse
    {
        $this->studyPlanService->delete($studyPlan);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Piano di studio eliminato.');
    }

    public function clone(CloneStudyPlanRequest $request, StudyPlan $studyPlan): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $cloned = $this->studyPlanService->clonePlan($user, $studyPlan);

        return redirect()
            ->route('study-plans.show', $cloned)
            ->with('success', 'Piano di studio importato nella tua area personale.');
    }
}
