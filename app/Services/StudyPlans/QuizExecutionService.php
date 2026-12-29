<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\SpacedRetrievalStrategyInterface;
use App\Enums\QuestionType;
use App\Events\QuizCompleted;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\QuizAttempt;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\SystemEventLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class QuizExecutionService
{
    public function __construct(
        private readonly StudyProgressService $progressService,
        private readonly SpacedRetrievalStrategyInterface $spacedRetrieval,
        private readonly ManualQuizGenerator $questions,
    ) {}

    /**
     * Evaluate MCQ and self-verified open-ended answers, persist QuizAttempt,
     * recalculate Spaced Retrieval next_review_date & plan average score, and dispatch QuizCompleted.
     *
     * @param  array<int|string, mixed>  $rawAnswers
     * @return array{
     *     attempt: QuizAttempt,
     *     next_review_date: CarbonImmutable|null,
     *     results: list<array{
     *         question_id: int,
     *         type: string,
     *         submitted: string,
     *         correct_answer: string,
     *         is_correct: bool,
     *         explanation: string|null
     *     }>
     * }
     */
    public function submitAttempt(User $student, StudyPlan $plan, StudyPlanItem $item, array $rawAnswers): array
    {
        $plan->loadMissing('course.archive');

        if ($plan->course !== null && $plan->course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        $state = $this->progressService->assertItemAccessible($student, $plan, $item);

        if (! $state->isCompleted()) {
            abort(403, 'Completa prima il PDF di questo passaggio per sbloccare il quiz.');
        }

        $item->loadMissing('quiz.questions.questionOptions');
        $quiz = $item->quiz;

        if ($quiz === null || $quiz->questions->isEmpty()) {
            abort(404, 'Nessun quiz disponibile per questo passaggio.');
        }

        $totalQuestions = $quiz->questions->count();
        $correctAnswers = 0;
        $results = [];

        foreach ($quiz->questions as $question) {
            $submittedRaw = $rawAnswers[$question->id] ?? $rawAnswers[(string) $question->id] ?? null;

            [$submittedText, $isCorrect] = $this->evaluateQuestion($question, $submittedRaw);

            // The author corrected the options while the student was answering: not a mistake of the student.
            if ($submittedText !== '' && $question->questionOptions->isNotEmpty() && ! $question->questionOptions->contains('label', $submittedText)) {
                throw ValidationException::withMessages([
                    'answers' => sprintf('La domanda %d è stata corretta mentre rispondevi: rileggila e invia di nuovo.', $question->position),
                ]);
            }

            if ($isCorrect) {
                $correctAnswers++;
            }

            $results[] = [
                'question_id' => $question->id,
                'type' => $question->type->value,
                'submitted' => $submittedText,
                'correct_answer' => $question->resolvedCorrectAnswer(),
                'is_correct' => $isCorrect,
                'explanation' => $question->explanation,
            ];
        }

        $scorePercentage = round(($correctAnswers / $totalQuestions) * 100, 2);
        $passed = $this->spacedRetrieval->isPassingScore($scorePercentage, $quiz->pass_threshold_percent);
        $completedAt = CarbonImmutable::now();

        $persisted = DB::transaction(function () use (
            $student,
            $plan,
            $quiz,
            $state,
            $totalQuestions,
            $correctAnswers,
            $scorePercentage,
            $passed,
            $results,
            $completedAt,
        ): array {
            $attempt = QuizAttempt::query()->create([
                'quiz_id' => $quiz->id,
                'user_id' => $student->id,
                'total_questions' => $totalQuestions,
                'correct_answers' => $correctAnswers,
                'passed' => $passed,
                'answers' => $results,
                'completed_at' => $completedAt,
            ]);
            // Refresh to load PostgreSQL GENERATED ALWAYS AS (...) STORED score_percentage.
            $attempt->refresh();

            $lockedState = StudyPlanItemState::query()
                ->whereKey($state->id)
                ->lockForUpdate()
                ->firstOrFail();

            $isDueReview = $plan->spaced_retrieval_enabled && $lockedState->isReviewDue();

            // A pass is a new step only if it is the first one or the review is due, otherwise
            // repeating the quiz would push the review months away. Without spaced retrieval
            // there is no schedule, so only the first pass counts.
            $isEarlyPass = $passed
                && $lockedState->consecutive_quiz_passes > 0
                && ($plan->spaced_retrieval_enabled
                    ? $lockedState->next_review_date !== null && ! $isDueReview
                    : true);

            $newConsecutivePasses = match (true) {
                ! $passed => 0,
                $isEarlyPass => $lockedState->consecutive_quiz_passes,
                default => $lockedState->consecutive_quiz_passes + 1,
            };
            $nextReviewDate = null;

            if ($plan->spaced_retrieval_enabled && $isEarlyPass) {
                $nextReviewDate = $lockedState->next_review_date;
            } elseif ($plan->spaced_retrieval_enabled) {
                $calculatedDate = $this->spacedRetrieval->calculateNextReviewDate(
                    scorePercentage: $scorePercentage,
                    consecutivePasses: $newConsecutivePasses,
                    completedAt: $completedAt,
                    passThreshold: $quiz->pass_threshold_percent,
                );
                $nextReviewDate = CarbonImmutable::instance($calculatedDate);
            }

            $lockedState->update([
                'consecutive_quiz_passes' => $newConsecutivePasses,
                'next_review_date' => $nextReviewDate,
            ]);

            $this->recalculateAverageQuizScore($lockedState->study_plan_progress_id, $plan->id, $student->id);

            return [
                'attempt' => $attempt,
                'next_review_date' => $nextReviewDate,
                'is_due_review' => $isDueReview,
            ];
        });

        QuizCompleted::dispatch(
            $student->id,
            $plan->id,
            $quiz->id,
            $persisted['attempt']->id,
            $scorePercentage,
            $passed,
            $completedAt,
            $persisted['is_due_review'],
        );

        return [
            'attempt' => $persisted['attempt'],
            'next_review_date' => $persisted['next_review_date'],
            'results' => $results,
        ];
    }

    public function reportQuestion(User $student, StudyPlan $plan, Question $question, string $reason, ?string $details = null): QuestionReport
    {
        $plan->loadMissing('course.archive');

        if ($plan->course !== null && $plan->course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        $this->assertInPlan($plan, $question);

        return DB::transaction(function () use ($student, $plan, $question, $reason, $details): QuestionReport {
            $report = QuestionReport::query()->create([
                'question_id' => $question->id,
                'reporter_id' => $student->id,
                'reason' => trim($reason),
                'details' => $details !== null && trim($details) !== '' ? trim($details) : null,
                'status' => 'open',
            ]);

            SystemEventLog::query()->create([
                'actor_user_id' => $student->id,
                'event_type' => 'study_plans.question_reported',
                'level' => 'warning',
                'description' => sprintf('Segnalazione inviata sulla domanda #%d del piano #%d.', $question->id, $plan->id),
                'context' => [
                    'question_report_id' => $report->id,
                    'question_id' => $question->id,
                    'study_plan_id' => $plan->id,
                    'reason' => $report->reason,
                ],
            ]);

            return $report;
        });
    }

    public function assertInPlan(StudyPlan $plan, Question $question): void
    {
        $question->loadMissing('quiz.studyPlanItem');

        if ($question->quiz?->studyPlanItem?->study_plan_id !== $plan->id) {
            abort(404, 'Domanda non appartenente a questo piano di studio.');
        }
    }

    /**
     * Quizzes already done keep their answers, score and points: an attempt has its own copy of them (ADR-022).
     *
     * @param  array{prompt: string, options: list<string|null>|null, correct_answer: string, explanation: string|null}  $correction
     * @return int how many open reports the correction closed
     */
    public function correctQuestion(StudyPlan $plan, Question $question, array $correction): int
    {
        $this->assertInPlan($plan, $question);

        [$data] = $this->questions->generate(['questions' => [[...$correction, 'type' => $question->type]]]);

        return DB::transaction(static function () use ($question, $data): int {
            $question->update([
                'prompt' => $data['prompt'],
                'correct_answer' => $data['options'] === null ? $data['correct_answer'] : null,
                'explanation' => $data['explanation'],
            ]);

            if ($data['options'] !== null) {
                $question->questionOptions()->delete();
                foreach ($data['options'] as $index => $label) {
                    $question->questionOptions()->create([
                        'position' => $index + 1,
                        'label' => $label,
                        'is_correct' => $label === $data['correct_answer'],
                    ]);
                }
            }

            return $question->reports()->open()->update(['status' => 'resolved', 'resolved_at' => now()]);
        });
    }

    public function resolveReport(StudyPlan $plan, QuestionReport $report): void
    {
        $report->loadMissing('question.quiz.studyPlanItem');

        if ($report->question?->quiz?->studyPlanItem?->study_plan_id !== $plan->id) {
            abort(404, 'Segnalazione non appartenente a questo piano di studio.');
        }

        if ($report->status === 'open') {
            $report->update(['status' => 'resolved', 'resolved_at' => now()]);
        }
    }

    /**
     * The reporter is deliberately not loaded: plan authors never see who reported.
     *
     * @return Collection<int, QuestionReport>
     */
    public function openReports(StudyPlan $plan): Collection
    {
        return QuestionReport::query()
            ->open()
            ->whereHas('question.quiz.studyPlanItem', static fn ($query) => $query->where('study_plan_id', $plan->id))
            ->with('question')
            ->latest()
            ->latest('id')
            ->get();
    }

    /**
     * @return array{0: string, 1: bool}
     */
    private function evaluateQuestion(Question $question, mixed $submittedRaw): array
    {
        if ($question->type === QuestionType::OpenEnded) {
            if (is_array($submittedRaw)) {
                $response = isset($submittedRaw['response']) && is_string($submittedRaw['response'])
                    ? trim($submittedRaw['response'])
                    : '';
                $selfVerified = filter_var(
                    $submittedRaw['self_verified_correct'] ?? false,
                    FILTER_VALIDATE_BOOLEAN,
                );

                return [$response, $selfVerified];
            }

            return [is_string($submittedRaw) ? trim($submittedRaw) : '', false];
        }

        $submitted = is_string($submittedRaw) ? trim($submittedRaw) : '';
        // Case is meaningful ("10 Mb/s" vs "10 MB/s"): compare the exact option text.
        $isCorrect = $submitted !== '' && $submitted === trim($question->resolvedCorrectAnswer());

        return [$submitted, $isCorrect];
    }

    private function recalculateAverageQuizScore(int $progressId, int $planId, int $userId): void
    {
        $average = QuizAttempt::averageBestScoreForUser($userId, $planId, precision: 2);

        StudyPlanProgress::query()
            ->whereKey($progressId)
            ->update([
                'average_quiz_score' => $average,
                'last_activity_at' => now(),
            ]);
    }
}
