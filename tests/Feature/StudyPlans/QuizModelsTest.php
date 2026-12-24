<?php

declare(strict_types=1);

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudyPlanItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('Quiz, Question, QuizAttempt and QuestionReport persist casts, relations and GDPR cascades cleanly', function (): void {
    $item = StudyPlanItem::factory()->create();
    $student = User::factory()->create();
    $reporter = User::factory()->create();

    $quiz = Quiz::factory()->create([
        'study_plan_item_id' => $item->id,
        'pass_threshold_percent' => 80.0,
    ]);

    $openQuestion = Question::factory()->openEnded()->create([
        'quiz_id' => $quiz->id,
        'position' => 2,
    ]);
    $mcqQuestion = Question::factory()->create([
        'quiz_id' => $quiz->id,
        'position' => 1,
    ]);

    $passedAttempt = QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $student->id,
        'total_questions' => 2,
        'correct_answers' => 2,
        'passed' => true,
        'answers' => [$mcqQuestion->id => 'Opzione A'],
    ]);
    $failedAttempt = QuizAttempt::factory()->failed()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $student->id,
    ]);

    $report = QuestionReport::factory()->create([
        'question_id' => $mcqQuestion->id,
        'reporter_id' => $reporter->id,
        'status' => 'open',
    ]);

    $loadedItem = StudyPlanItem::query()->with('quiz.questions.questionOptions')->findOrFail($item->id);
    $freshMcq = Question::query()->with('questionOptions')->findOrFail($mcqQuestion->id);
    $freshOpen = Question::query()->with('questionOptions')->findOrFail($openQuestion->id);

    expect($loadedItem->quiz?->id)->toBe($quiz->id)
        ->and($loadedItem->quiz?->questions->pluck('position')->all())->toBe([1, 2])
        ->and($freshMcq->type)->toBe(QuestionType::MultipleChoice)
        ->and($freshMcq->isMultipleChoice())->toBeTrue()
        ->and($freshMcq->optionLabels())->toBe(['Opzione A', 'Opzione B', 'Opzione C', 'Opzione D'])
        ->and($freshMcq->resolvedCorrectAnswer())->toBe('Opzione A')
        ->and($freshOpen->type)->toBe(QuestionType::OpenEnded)
        ->and($freshOpen->isOpenEnded())->toBeTrue()
        ->and($freshOpen->optionLabels())->toBeNull()
        ->and($passedAttempt->fresh()?->score_percentage)->toBe(100.0)
        ->and(QuizAttempt::query()->passed()->pluck('id')->all())->toBe([$passedAttempt->id])
        ->and(QuestionReport::query()->open()->pluck('id')->all())->toBe([$report->id]);

    // Deleting reporter nullifies reporter_id on QuestionReport (GDPR-safe)
    $reporter->delete();
    expect($report->fresh()?->reporter_id)->toBeNull();

    // Deleting student cascades personal QuizAttempts
    $student->delete();
    expect(QuizAttempt::query()->whereKey($passedAttempt->id)->exists())->toBeFalse()
        ->and(QuizAttempt::query()->whereKey($failedAttempt->id)->exists())->toBeFalse();
});

test('quizzes enforces 1:1 unique study_plan_item_id constraint', function (): void {
    $item = StudyPlanItem::factory()->create();
    Quiz::factory()->create(['study_plan_item_id' => $item->id]);

    expect(fn () => Quiz::factory()->create(['study_plan_item_id' => $item->id]))
        ->toThrow(QueryException::class);
});

test('questions enforces unique position per quiz', function (): void {
    $quiz = Quiz::factory()->create();
    Question::factory()->create(['quiz_id' => $quiz->id, 'position' => 1]);

    expect(fn () => Question::factory()->create(['quiz_id' => $quiz->id, 'position' => 1]))
        ->toThrow(QueryException::class);
});
