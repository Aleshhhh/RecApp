<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Exceptions\AiQuizGenerationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StudyPlans\GenerateAiQuizRequest;
use App\Http\Requests\StudyPlans\StoreQuestionReportRequest;
use App\Http\Requests\StudyPlans\SubmitQuizAttemptRequest;
use App\Http\Requests\StudyPlans\UpdateQuestionRequest;
use App\Models\Material;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Services\StudyPlans\AiQuizDraftService;
use App\Services\StudyPlans\QuizExecutionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

final class QuizController extends Controller
{
    public function __construct(
        private readonly QuizExecutionService $quizExecutionService,
        private readonly AiQuizDraftService $aiQuizDraftService,
    ) {}

    public function generateAi(GenerateAiQuizRequest $request): JsonResponse
    {
        /** @var array{material_id: int|string, question_count?: int|string|null, difficulty?: string|null, include_open_ended?: bool|int|string|null, focus_notes?: string|null} $validated */
        $validated = $request->validated();

        $material = Material::query()
            ->with('course.archive')
            ->findOrFail((int) $validated['material_id']);

        $questionCount = isset($validated['question_count']) && is_numeric($validated['question_count'])
            ? (int) $validated['question_count']
            : 5;

        $difficulty = isset($validated['difficulty'])
            ? $validated['difficulty']
            : 'intermedio';

        $includeOpenEnded = array_key_exists('include_open_ended', $validated) && $validated['include_open_ended'] !== null
            ? (bool) $validated['include_open_ended']
            : true;

        $focusNotes = isset($validated['focus_notes']) && trim($validated['focus_notes']) !== ''
            ? trim($validated['focus_notes'])
            : null;

        try {
            $draft = $this->aiQuizDraftService->generateDraftForMaterial(
                material: $material,
                questionCount: $questionCount,
                difficulty: $difficulty,
                includeOpenEnded: $includeOpenEnded,
                focusNotes: $focusNotes,
            );
        } catch (AiQuizGenerationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->httpStatus());
        }

        return response()->json($draft, 200);
    }

    public function submit(SubmitQuizAttemptRequest $request, StudyPlan $studyPlan, StudyPlanItem $item): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $studyPlan);

        $user = $this->authenticatedUser($request);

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

        // Not Number::percentage(): the PHP image has no Italian data, and it would write "33.3%".
        $score = str_replace('.', ',', (string) round($attempt->score_percentage, 1)).'%';
        $tally = sprintf(
            '%d/%d %s',
            $attempt->correct_answers,
            $attempt->total_questions,
            $attempt->total_questions === 1 ? 'risposta corretta' : 'risposte corrette',
        );
        $message = $attempt->passed
            ? "Quiz superato con {$score} ({$tally})!"
            : "Quiz completato con {$score} ({$tally}). Ripassa e riprova!";

        if ($attempt->passed && $outcome['next_review_date'] !== null) {
            $message .= ' Prossimo ripasso: '.$outcome['next_review_date']->format('d/m/Y').'.';
        }

        return redirect()
            ->route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $item->id])
            ->with($attempt->passed ? 'success' : 'warning', $message)
            ->with('quiz_attempt_id', $attempt->id);
    }

    public function editQuestion(StudyPlan $studyPlan, Question $question): View
    {
        Gate::authorize('update', $studyPlan);

        $this->quizExecutionService->assertInPlan($studyPlan, $question);

        return view('study-plans.question', [
            'studyPlan' => $studyPlan,
            'question' => $question->load('questionOptions'),
            'openReports' => $question->reports()->open()->latest()->get(),
        ]);
    }

    public function updateQuestion(UpdateQuestionRequest $request, StudyPlan $studyPlan, Question $question): RedirectResponse
    {
        $closedReports = $this->quizExecutionService->correctQuestion($studyPlan, $question, $request->correction());

        return redirect()
            ->route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $question->quiz?->study_plan_item_id])
            ->with('success', match ($closedReports) {
                0 => 'Domanda corretta.',
                1 => 'Domanda corretta e segnalazione chiusa.',
                default => "Domanda corretta e {$closedReports} segnalazioni chiuse.",
            });
    }

    public function resolveReport(StudyPlan $studyPlan, QuestionReport $report): RedirectResponse
    {
        Gate::authorize('update', $studyPlan);

        $this->quizExecutionService->resolveReport($studyPlan, $report);

        return redirect()
            ->route('study-plans.show', $studyPlan)
            ->with('success', 'Segnalazione segnata come risolta.');
    }

    public function report(StoreQuestionReportRequest $request, StudyPlan $studyPlan, Question $question): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $studyPlan);

        $user = $this->authenticatedUser($request);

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
            ->route('study-plans.show', ['studyPlan' => $studyPlan, 'item' => $question->quiz?->study_plan_item_id])
            ->with('success', 'Segnalazione inviata con successo. Grazie per il tuo contributo!');
    }
}
