<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudyPlans\StoreQuestionReportRequest;
use App\Http\Requests\StudyPlans\SubmitQuizAttemptRequest;
use App\Models\Question;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\User;
use App\Services\StudyPlans\QuizExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class QuizController extends Controller
{
    public function __construct(
        private readonly QuizExecutionService $quizExecutionService,
    ) {}

    public function submit(SubmitQuizAttemptRequest $request, StudyPlan $studyPlan, StudyPlanItem $item): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $studyPlan);

        /** @var User $user */
        $user = $request->user();

        /** @var array<int|string, mixed> $answers */
        $answers = $request->validated('answers');

        $outcome = $this->quizExecutionService->submitAttempt($user, $studyPlan, $item, $answers);
        $attempt = $outcome['attempt'];

        if ($request->expectsJson()) {
            return response()->json([
                'attempt_id' => $attempt->id,
                'total_questions' => $attempt->total_questions,
                'correct_answers' => $attempt->correct_answers,
                'score_percentage' => $attempt->score_percentage,
                'passed' => $attempt->passed,
                'next_review_date' => $outcome['next_review_date']?->toIso8601String(),
                'results' => $outcome['results'],
            ]);
        }

        $message = $attempt->passed
            ? sprintf('Quiz superato con %.1f%% (%d/%d risposte corrette)!', $attempt->score_percentage, $attempt->correct_answers, $attempt->total_questions)
            : sprintf('Quiz completato con %.1f%% (%d/%d). Ripassa e riprova!', $attempt->score_percentage, $attempt->correct_answers, $attempt->total_questions);

        return redirect()
            ->route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $item->id])
            ->with($attempt->passed ? 'success' : 'warning', $message);
    }

    public function report(StoreQuestionReportRequest $request, StudyPlan $studyPlan, Question $question): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $studyPlan);

        /** @var User $user */
        $user = $request->user();

        $reason = (string) $request->validated('reason');
        $details = is_string($request->validated('details')) ? $request->validated('details') : null;

        $report = $this->quizExecutionService->reportQuestion($user, $studyPlan, $question, $reason, $details);

        if ($request->expectsJson()) {
            return response()->json([
                'report_id' => $report->id,
                'status' => $report->status,
            ], 201);
        }

        return redirect()
            ->route('study-plans.show', $studyPlan)
            ->with('success', 'Segnalazione inviata con successo. Grazie per il tuo contributo!');
    }
}
