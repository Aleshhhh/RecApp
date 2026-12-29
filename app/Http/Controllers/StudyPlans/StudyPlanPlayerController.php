<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudyPlans\CompleteStudyPlanItemRequest;
use App\Http\Requests\StudyPlans\RecordPageProgressRequest;
use App\Models\QuizAttempt;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Services\StudyPlans\LearningDashboardService;
use App\Services\StudyPlans\QuizExecutionService;
use App\Services\StudyPlans\StudyProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class StudyPlanPlayerController extends Controller
{
    public function __construct(
        private readonly StudyProgressService $progressService,
        private readonly QuizExecutionService $quizExecutionService,
        private readonly LearningDashboardService $dashboardService,
    ) {}

    public function show(Request $request, StudyPlan $studyPlan): View
    {
        Gate::authorize('view', $studyPlan);

        $user = $this->authenticatedUser($request);
        $requestedItemId = is_numeric($request->query('item')) ? (int) $request->query('item') : null;
        $playerState = $this->progressService->loadPlayerState($user, $studyPlan, $requestedItemId);

        // Flashed by QuizController::submit, so a reload shows the normal page.
        $attemptId = $request->session()->get('quiz_attempt_id');
        $quiz = $playerState['activeItem']?->quiz;
        $attempt = is_int($attemptId) && $quiz !== null
            ? QuizAttempt::query()->whereBelongsTo($quiz)->whereBelongsTo($user)->find($attemptId)
            : null;
        $isReview = $attempt?->passed === true
            && $playerState['statesByItem']->get($quiz->study_plan_item_id)?->isCompleted() === true;

        return view('study-plans.player', [
            ...$playerState,
            'reviewedAttempt' => $attempt,
            // After a review the student goes on with the next one, without passing from the dashboard.
            'nextReview' => $isReview ? ($this->dashboardService->forUser($user)['due_reviews'][0] ?? null) : null,
            'openReports' => $user->can('update', $studyPlan)
                ? $this->quizExecutionService->openReports($studyPlan)
                : null,
        ]);
    }

    /**
     * The player asks for the address and shows the PDF inside the page. A link instead is taken straight to the file:
     * the address lasts a few minutes, so it is made when the link is followed and not when the page opens.
     */
    public function pdfUrl(Request $request, StudyPlan $studyPlan, StudyPlanItem $item): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $studyPlan);

        $user = $this->authenticatedUser($request);

        $url = $this->progressService->temporaryPdfUrl($user, $studyPlan, $item);

        if ($request->expectsJson()) {
            return response()->json([
                'item_id' => $item->id,
                'url' => $url,
            ]);
        }

        return redirect()->away($url);
    }

    public function updatePage(RecordPageProgressRequest $request, StudyPlan $studyPlan, StudyPlanItem $item): JsonResponse
    {
        Gate::authorize('view', $studyPlan);

        $user = $this->authenticatedUser($request);
        $page = (int) $request->validated('page');

        $state = $this->progressService->recordPageProgress($user, $studyPlan, $item, $page);

        return response()->json([
            'item_id' => $item->id,
            'status' => $state->status->value,
            'last_page_viewed' => $state->last_page_viewed,
        ]);
    }

    public function completeItem(CompleteStudyPlanItemRequest $request, StudyPlan $studyPlan, StudyPlanItem $item): JsonResponse|RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $rawPage = $request->validated('page');
        $reachedPage = is_numeric($rawPage) ? (int) $rawPage : null;

        $result = $this->progressService->completeItem($user, $studyPlan, $item, $reachedPage);

        if ($request->expectsJson()) {
            return response()->json([
                'item_id' => $item->id,
                'status' => $result['state']->status->value,
                'completion_percentage' => $result['progress']->completion_percentage,
                'next_unlocked_item_id' => $result['next_unlocked_item_id'],
                'plan_completed' => $result['progress']->isCompleted(),
                'newly_completed' => $result['newly_completed'],
            ]);
        }

        $planCompleted = $result['newly_completed'] && $result['progress']->isCompleted();
        $opensQuiz = $result['newly_completed'] && $item->quiz()->has('questions')->exists();
        // The quiz just opened comes before the next file. At the end of the plan stay on the last file: without an item
        // the player opens the first one.
        $nextItemId = $opensQuiz ? $item->id : ($result['next_unlocked_item_id'] ?? $item->id);

        return redirect()
            ->to(route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $nextItemId]).($opensQuiz && ! $planCompleted ? '#quiz' : ''))
            ->with('plan_completed', $planCompleted)
            ->with('success', match (true) {
                ! $result['newly_completed'] => 'Questo file era già stato completato.',
                $opensQuiz && $planCompleted => 'File completato! Hai finito il piano di studio: resta il quiz di questo file.',
                $opensQuiz && $result['next_unlocked_item_id'] !== null => 'File completato! Ora puoi fare il quiz, e il passaggio successivo è sbloccato.',
                $opensQuiz => 'File completato! Ora puoi fare il quiz.',
                $result['next_unlocked_item_id'] !== null => 'File completato! Passaggio successivo sbloccato.',
                $result['progress']->isCompleted() => 'File completato! Hai finito il piano di studio.',
                default => 'File completato!',
            });
    }
}
