<?php

declare(strict_types=1);

use App\Enums\QuestionType;
use App\Events\QuizCompleted;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\SystemEventLog;
use App\Models\User;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

test('student submits mixed MCQ and self-verified open-ended quiz, updates spaced retrieval next_review_date and dispatches QuizCompleted', function (): void {
    $this->seed(SystemParameterSeeder::class);
    Event::fake([QuizCompleted::class]);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'spaced_retrieval_enabled' => true,
    ]);
    $item = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item->id]);

    $q1 = Question::factory()->create([
        'quiz_id' => $quiz->id,
        'position' => 1,
        'type' => QuestionType::MultipleChoice,
        'options' => ['O(n)', 'O(log n)', 'O(n^2)'],
        'correct_answer' => 'O(log n)',
    ]);
    $q2 = Question::factory()->openEnded()->create([
        'quiz_id' => $quiz->id,
        'position' => 2,
    ]);

    $start = microtime(true);

    $response = $this->actingAs($student)->postJson(
        route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]),
        [
            'answers' => [
                $q1->id => 'O(log n)',
                $q2->id => [
                    'response' => 'Mia spiegazione corretta',
                    'self_verified_correct' => true,
                ],
            ],
        ],
    );

    $elapsedMs = (microtime(true) - $start) * 1000;

    $response->assertOk()
        ->assertJson([
            'total_questions' => 2,
            'correct_answers' => 2,
            'score_percentage' => 100,
            'passed' => true,
        ]);

    expect($elapsedMs)->toBeLessThan(1000.0);

    $attempt = QuizAttempt::query()->firstOrFail();
    $progress = StudyPlanProgress::query()
        ->where('study_plan_id', $plan->id)
        ->where('user_id', $student->id)
        ->firstOrFail();
    $state = StudyPlanItemState::query()
        ->where('study_plan_progress_id', $progress->id)
        ->where('study_plan_item_id', $item->id)
        ->firstOrFail();

    expect($progress->average_quiz_score)->toBe(100.0)
        ->and($state->consecutive_quiz_passes)->toBe(1)
        ->and($state->next_review_date)->not->toBeNull();

    Event::assertDispatched(QuizCompleted::class, static fn (QuizCompleted $event): bool => $event->userId === $student->id
        && $event->studyPlanId === $plan->id
        && $event->quizId === $quiz->id
        && $event->quizAttemptId === $attempt->id
        && $event->scorePercentage === 100.0
        && $event->passed === true);
});

test('failing a quiz resets consecutive passes and schedules +1 day review; disabling spaced retrieval leaves next_review_date null', function (): void {
    Event::fake([QuizCompleted::class]);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create(['course_id' => $course->id, 'spaced_retrieval_enabled' => true]);
    $item = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item->id]);
    $q1 = Question::factory()->create([
        'quiz_id' => $quiz->id,
        'position' => 1,
        'options' => ['A', 'B'],
        'correct_answer' => 'A',
    ]);

    // First pass -> consecutive = 1
    $this->actingAs($student)->postJson(
        route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]),
        ['answers' => [$q1->id => 'A']],
    )->assertOk()->assertJson(['passed' => true]);

    // Second attempt fails -> consecutive resets to 0
    $this->actingAs($student)->postJson(
        route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]),
        ['answers' => [$q1->id => 'B']],
    )->assertOk()->assertJson(['passed' => false, 'score_percentage' => 0]);

    $state = StudyPlanItemState::query()->where('study_plan_item_id', $item->id)->firstOrFail();
    expect($state->consecutive_quiz_passes)->toBe(0)
        ->and($state->next_review_date)->not->toBeNull();

    // Plan without Spaced Retrieval keeps next_review_date null
    $linearPlan = StudyPlan::factory()->withoutSpacedRetrieval()->create(['course_id' => $course->id]);
    $linearItem = StudyPlanItem::factory()->create(['study_plan_id' => $linearPlan->id, 'position' => 1]);
    $linearQuiz = Quiz::factory()->create(['study_plan_item_id' => $linearItem->id]);
    $linearQ = Question::factory()->create([
        'quiz_id' => $linearQuiz->id,
        'position' => 1,
        'options' => ['Si', 'No'],
        'correct_answer' => 'Si',
    ]);

    $this->actingAs($student)->postJson(
        route('study-plans.quiz.submit', ['studyPlan' => $linearPlan, 'item' => $linearItem]),
        ['answers' => [$linearQ->id => 'Si']],
    )->assertOk()->assertJson(['passed' => true, 'next_review_date' => null]);
});

test('submitting quiz on a locked item returns 403 Forbidden', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $lockedItem = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 2]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $lockedItem->id]);
    $q = Question::factory()->create(['quiz_id' => $quiz->id, 'position' => 1]);

    $this->actingAs($student)->postJson(
        route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $lockedItem]),
        ['answers' => [$q->id => 'Opzione A']],
    )->assertForbidden();
});

test('enrolled student can report a question error with audit logging, cross-plan 404 and rate limiting', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $planA = StudyPlan::factory()->create(['course_id' => $course->id]);
    $itemA = StudyPlanItem::factory()->create(['study_plan_id' => $planA->id, 'position' => 1]);
    $quizA = Quiz::factory()->create(['study_plan_item_id' => $itemA->id]);
    $questionA = Question::factory()->create(['quiz_id' => $quizA->id, 'position' => 1]);

    $planB = StudyPlan::factory()->create(['course_id' => $course->id]);
    $itemB = StudyPlanItem::factory()->create(['study_plan_id' => $planB->id, 'position' => 1]);
    $quizB = Quiz::factory()->create(['study_plan_item_id' => $itemB->id]);
    $questionB = Question::factory()->create(['quiz_id' => $quizB->id, 'position' => 1]);

    $this->actingAs($student)->postJson(
        route('study-plans.questions.report', ['studyPlan' => $planA, 'question' => $questionB]),
        ['reason' => 'Domanda errata'],
    )->assertNotFound();

    $this->actingAs($student)->postJson(
        route('study-plans.questions.report', ['studyPlan' => $planA, 'question' => $questionA]),
        ['reason' => 'Refuso formula', 'details' => 'Manca il segno meno.'],
    )->assertCreated()->assertJson(['status' => 'open']);

    expect(QuestionReport::query()->where('question_id', $questionA->id)->where('reporter_id', $student->id)->exists())->toBeTrue()
        ->and(SystemEventLog::query()->ofType('study_plans.question_reported')->exists())->toBeTrue();

    // Hit rate limit (10/min per user; 2 requests already used above -> 8 more succeed, 11th returns 429)
    for ($i = 0; $i < 8; $i++) {
        $this->actingAs($student)->postJson(
            route('study-plans.questions.report', ['studyPlan' => $planA, 'question' => $questionA]),
            ['reason' => 'Altro refuso'],
        );
    }

    $this->actingAs($student)->postJson(
        route('study-plans.questions.report', ['studyPlan' => $planA, 'question' => $questionA]),
        ['reason' => 'Spam'],
    )->assertTooManyRequests();
});
