<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Contracts\EnrollmentCheckerContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\StudyPlans\StoreStudyPlanRequest;
use App\Http\Requests\StudyPlans\UpdateStudyPlanRequest;
use App\Models\Course;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\StudyPlans\StudyPlanService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class StudyPlanController extends Controller
{
    public function __construct(
        private readonly StudyPlanService $studyPlanService,
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $courseQuery = Course::query()
            ->active()
            ->with(['materials' => static fn ($q) => $q->orderBy('title')])
            ->orderBy('name');

        if (! $user->isAdmin()) {
            $enrolledIds = $this->enrollmentChecker->enrolledCourseIds($user->id);
            $courseQuery->whereIn('id', $enrolledIds);
        }

        $courses = $courseQuery->get();

        return view('study-plans.editor', [
            'courses' => $courses,
            'selectedCourseId' => is_numeric($request->query('course')) ? (int) $request->query('course') : ($courses->first()?->id),
        ]);
    }

    public function store(StoreStudyPlanRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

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

    public function destroy(StudyPlan $studyPlan): RedirectResponse
    {
        Gate::authorize('delete', $studyPlan);

        $this->studyPlanService->delete($studyPlan);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Piano di studio eliminato.');
    }

    public function clone(Request $request, StudyPlan $studyPlan): RedirectResponse
    {
        Gate::authorize('clone', $studyPlan);

        /** @var User $user */
        $user = $request->user();

        $cloned = $this->studyPlanService->clonePlan($user, $studyPlan);

        return redirect()
            ->route('study-plans.show', $cloned)
            ->with('success', 'Piano di studio importato nella tua area personale.');
    }
}
