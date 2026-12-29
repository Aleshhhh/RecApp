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

    $q1 = Question::factory()->withOptions(['O(n)', 'O(log n)', 'O(n^2)'], 'O(log n)')->create([
        'quiz_id' => $quiz->id,
        'position' => 1,
        'type' => QuestionType::MultipleChoice,
    ]);
    $q2 = Question::factory()->openEnded()->create([
        'quiz_id' => $quiz->id,
        'position' => 2,
    ]);

    completeFile($student, $plan, $item);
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
    $q1 = Question::factory()->withOptions(['A', 'B'], 'A')->create([
        'quiz_id' => $quiz->id,
        'position' => 1,
    ]);

    completeFile($student, $plan, $item);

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
    $linearQ = Question::factory()->withOptions(['Si', 'No'], 'Si')->create([
        'quiz_id' => $linearQuiz->id,
        'position' => 1,
    ]);

    completeFile($student, $linearPlan, $linearItem);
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

/**
 * @return array{student: User, author: User, plan: StudyPlan, item: StudyPlanItem, question: Question}
 */
function singleQuestionPlan(array $options = ['Si', 'No'], string $correct = 'Si'): array
{
    $course = Course::factory()->create();
    $student = User::factory()->create();
    $author = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);
    $item = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item->id]);
    $question = Question::factory()->withOptions($options, $correct)->create([
        'quiz_id' => $quiz->id,
        'position' => 1,
        'prompt' => 'Quale unità indica i byte?',
        'explanation' => 'La B maiuscola indica il byte.',
    ]);
    completeFile($student, $plan, $item);

    return compact('student', 'author', 'plan', 'item', 'question');
}

test('multiple choice options that differ only in case are not interchangeable', function (): void {
    ['student' => $student, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan(['10 Mb/s', '10 MB/s'], '10 MB/s');
    $url = route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]);

    $this->actingAs($student)->postJson($url, ['answers' => [$question->id => '10 Mb/s']])
        ->assertOk()->assertJson(['correct_answers' => 0, 'passed' => false]);
    $this->actingAs($student)->postJson($url, ['answers' => [$question->id => ' 10 MB/s ']])
        ->assertOk()->assertJson(['correct_answers' => 1, 'passed' => true]);
});

test('after submitting, the plan page reviews that attempt once and only for its owner', function (): void {
    ['student' => $student, 'author' => $author, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    $show = route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]);

    $this->actingAs($student)
        ->post(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]), ['answers' => [$question->id => 'No']])
        ->assertRedirect($show)
        ->assertSessionHas('warning', 'Quiz completato con 0% (0/1 risposta corretta). Ripassa e riprova!')
        ->assertSessionHas('quiz_attempt_id');
    $attemptId = QuizAttempt::query()->value('id');

    $this->get($show)->assertOk()
        ->assertSee('Risultato del tentativo')
        ->assertSee('Sbagliata')
        ->assertSeeInOrder(['La tua risposta', 'No', 'Risposta corretta', 'Si', 'La B maiuscola indica il byte.']);
    $this->get($show)->assertOk()->assertDontSee('Risultato del tentativo');

    $this->actingAs($author)->withSession(['quiz_attempt_id' => $attemptId])
        ->get($show)->assertOk()->assertDontSee('Risultato del tentativo');
});

test('an early pass does not advance the spaced review, a due pass does and a fail resets it', function (): void {
    ['student' => $student, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    $url = route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]);
    $submit = fn (string $answer) => $this->actingAs($student)->postJson($url, ['answers' => [$question->id => $answer]])->assertOk();
    $state = static fn (): StudyPlanItemState => StudyPlanItemState::query()->where('study_plan_item_id', $item->id)->firstOrFail();

    $this->freezeSecond();
    $first = $submit('Si')->json('next_review_date');

    foreach (range(1, 4) as $ignored) {
        $this->travel(10)->seconds();
        expect($submit('Si')->json('next_review_date'))->toBe($first);
    }
    expect($state()->consecutive_quiz_passes)->toBe(1);

    $this->travelTo($state()->next_review_date);
    $submit('Si');
    expect($state()->consecutive_quiz_passes)->toBe(2)
        ->and($state()->next_review_date->greaterThan($first))->toBeTrue();

    $submit('No');
    expect($state()->consecutive_quiz_passes)->toBe(0);
});

test('open reports are shown to who may update the plan, who can resolve them', function (): void {
    ['student' => $student, 'author' => $author, 'plan' => $plan, 'question' => $question] = singleQuestionPlan();
    $report = QuestionReport::query()->create([
        'question_id' => $question->id,
        'reporter_id' => $student->id,
        'reason' => 'Risposta ambigua',
        'details' => 'Le due opzioni si confondono.',
        'status' => 'open',
    ]);
    $show = route('study-plans.show', $plan);
    $resolve = route('study-plans.reports.resolve', ['studyPlan' => $plan, 'report' => $report]);

    $this->actingAs($student)->get($show)->assertOk()
        ->assertDontSee('Segnalazioni aperte')->assertDontSee('Risposta ambigua');
    $this->patch($resolve)->assertForbidden();

    $this->actingAs($author)->get($show)->assertOk()
        ->assertSee('Segnalazioni aperte')
        ->assertSee('Risposta ambigua')
        ->assertSee('Le due opzioni si confondono.')
        ->assertSee('Segna come risolta')
        ->assertDontSee($student->name);

    $otherPlan = StudyPlan::factory()->create(['course_id' => $plan->course_id, 'author_id' => $author->id]);
    $this->patch(route('study-plans.reports.resolve', ['studyPlan' => $otherPlan, 'report' => $report]))->assertNotFound();

    $this->patch($resolve)->assertRedirect($show);
    expect($report->refresh()->status)->toBe('resolved')
        ->and($report->resolved_at)->not->toBeNull();
    $this->get($show)->assertDontSee('Risposta ambigua');
});

test('who may update a plan corrects a question, and quizzes already done do not change', function (): void {
    ['student' => $student, 'author' => $author, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    $submit = route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]);
    $edit = route('study-plans.questions.edit', ['studyPlan' => $plan, 'question' => $question]);
    $update = route('study-plans.questions.update', ['studyPlan' => $plan, 'question' => $question]);
    $show = route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]);
    $correction = [
        'prompt' => 'Quale lettera indica i byte?',
        'options' => ['b minuscola', 'B maiuscola', '', null],
        'correct_option' => 1,
        'explanation' => '',
    ];

    $this->actingAs($student)->postJson($submit, ['answers' => [$question->id => 'Si']])->assertOk()->assertJson(['passed' => true]);
    $attempt = QuizAttempt::query()->sole();
    $answers = $attempt->answers;
    $report = QuestionReport::query()->create([
        'question_id' => $question->id,
        'reporter_id' => $student->id,
        'reason' => 'Risposta ambigua',
        'status' => 'open',
    ]);

    $this->get($show)->assertSee('Segnala un errore in una domanda')->assertDontSee($edit);
    $this->get($edit)->assertForbidden();
    $this->patch($update, $correction)->assertForbidden();

    $this->actingAs($author)->get($show)->assertOk()->assertSee($edit)->assertDontSee('Segnala un errore in una domanda');
    $this->get($edit)->assertOk()
        ->assertSee('Quale unità indica i byte?')
        ->assertSee('Risposta ambigua')
        ->assertDontSee($student->name);

    $otherPlan = StudyPlan::factory()->create(['course_id' => $plan->course_id, 'author_id' => $author->id]);
    $this->get(route('study-plans.questions.edit', ['studyPlan' => $otherPlan, 'question' => $question]))->assertNotFound();
    $this->patch(route('study-plans.questions.update', ['studyPlan' => $otherPlan, 'question' => $question]), $correction)->assertNotFound();

    $this->from($edit)->patch($update, $correction)->assertRedirect($show)->assertSessionHas('success', 'Domanda corretta e segnalazione chiusa.');
    $question->refresh();
    expect($question->prompt)->toBe('Quale lettera indica i byte?')
        ->and($question->explanation)->toBeNull()
        ->and($question->questionOptions()->orderBy('position')->pluck('is_correct', 'label')->all())->toBe(['b minuscola' => false, 'B maiuscola' => true])
        ->and($report->refresh()->status)->toBe('resolved')
        ->and($attempt->refresh()->answers)->toBe($answers)
        ->and($attempt->passed)->toBeTrue();

    // An answer chosen among the old options is not a wrong answer, and what was written next to it stays
    $open = Question::factory()->openEnded()->create(['quiz_id' => $question->quiz_id, 'position' => 2]);
    $written = [$open->id => ['response' => 'La mia risposta & altro', 'self_verified_correct' => '1']];
    $this->actingAs($student)->from($show)->post($submit, ['answers' => [$question->id => 'Si'] + $written])->assertRedirect($show)
        ->assertSessionHasErrors(['answers' => 'La domanda 1 è stata corretta mentre rispondevi: rileggila e invia di nuovo.']);
    $this->get($show)->assertSee('La mia risposta & altro')->assertSee('hasViewedReference: true', false);
    expect(QuizAttempt::query()->count())->toBe(1);
    $this->postJson($submit, ['answers' => [$question->id => 'B maiuscola'] + $written])->assertOk()->assertJson(['passed' => true]);
});

test('a correction needs two different options, a marked one with a text, and a solution for an open question', function (): void {
    ['author' => $author, 'plan' => $plan, 'question' => $question] = singleQuestionPlan();
    $update = route('study-plans.questions.update', ['studyPlan' => $plan, 'question' => $question]);
    $send = fn (array $fields) => $this->actingAs($author)->patch($update, ['prompt' => 'Nuova?', 'options' => ['Si', 'No'], 'correct_option' => 0, ...$fields]);

    $send(['prompt' => ''])->assertSessionHasErrors('prompt');
    $send(['options' => ['Si', ' Si ', '']])->assertSessionHasErrors(['options' => 'Scrivi almeno 2 opzioni diverse tra loro.']);
    $send(['options' => ['Si', 'No', ''], 'correct_option' => 2])->assertSessionHasErrors('correct_option');
    $send(['correct_option' => 9])->assertSessionHasErrors('correct_option');
    expect($question->refresh()->prompt)->toBe('Quale unità indica i byte?');

    $open = Question::factory()->openEnded()->create(['quiz_id' => $question->quiz_id, 'position' => 2]);
    $update = route('study-plans.questions.update', ['studyPlan' => $plan, 'question' => $open]);
    $this->get(route('study-plans.questions.edit', ['studyPlan' => $plan, 'question' => $open]))->assertOk()
        ->assertSee('Soluzione di riferimento')->assertDontSee('name="correct_option"', false);
    $this->patch($update, ['prompt' => 'Perché?'])->assertSessionHasErrors('correct_answer');
    $this->patch($update, ['prompt' => 'Perché?', 'correct_answer' => 'Perché sì.'])->assertSessionHas('success', 'Domanda corretta.');
    expect($open->refresh()->correct_answer)->toBe('Perché sì.')->and($open->questionOptions()->count())->toBe(0);
});

test('who may update a plan gets a prefilled edit dialog and can turn it private', function (): void {
    ['student' => $student, 'author' => $author, 'plan' => $plan] = singleQuestionPlan();
    $show = route('study-plans.show', $plan);

    $this->actingAs($student)->get($show)->assertOk()->assertDontSee('Modifica piano');
    $this->actingAs($author)->get($show)->assertOk()
        ->assertSee('Modifica piano')
        ->assertSee('value="'.e($plan->title).'"', false)
        ->assertSee('editPlan: false', false);

    $this->from($show)->patch(route('study-plans.update', $plan), ['title' => ''])->assertRedirect($show);
    $this->get($show)->assertSee('editPlan: true', false)->assertSee('Il titolo del piano di studio è obbligatorio.');

    $this->patch(route('study-plans.update', $plan), ['title' => 'Nuovo titolo', 'is_public' => '0', 'spaced_retrieval_enabled' => '0'])
        ->assertRedirect($show);
    expect($plan->refresh()->is_public)->toBeFalse()->and($plan->title)->toBe('Nuovo titolo');
});

test('the plan page uses the singular for one step and drops a useless decimal', function (): void {
    ['student' => $student, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    $this->actingAs($student)->postJson(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]), ['answers' => [$question->id => 'Si']]);

    $this->get(route('study-plans.show', $plan))->assertOk()
        ->assertSee('<span>1 passaggio</span>', false)
        ->assertSee('>100%</strong>', false);
});

test('a review counts for the whole day it falls on, not from the hour of the last quiz', function (): void {
    ['student' => $student, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    $submit = fn () => $this->actingAs($student)
        ->post(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]), ['answers' => [$question->id => 'Si']]);
    $state = static fn (): StudyPlanItemState => StudyPlanItemState::query()->where('study_plan_item_id', $item->id)->firstOrFail();

    $this->travelTo('2026-12-01 21:30:00');
    $submit()->assertSessionHas('success', 'Quiz superato con 100% (1/1 risposta corretta)! Prossimo ripasso: 04/12/2026.');

    $this->travelTo('2026-12-03 23:59:00');
    $this->get(route('dashboard'))->assertOk()->assertDontSee('Ripassi Spaced Retrieval in scadenza');
    $submit();
    expect($state()->consecutive_quiz_passes)->toBe(1);

    $this->travelTo('2026-12-04 08:00:00');
    $this->get(route('dashboard'))->assertOk()->assertSee('Ripassi Spaced Retrieval in scadenza');
    $this->get(route('study-plans.show', $plan))->assertOk()->assertSee('Ripasso da fare');
    expect(StudyPlanItemState::query()->dueForReview()->count())->toBe(1);

    Event::fake([QuizCompleted::class]);
    $submit();
    $submit();
    expect($state()->consecutive_quiz_passes)->toBe(2);
    Event::assertDispatched(QuizCompleted::class, 2);
    Event::assertDispatched(QuizCompleted::class, static fn (QuizCompleted $event): bool => $event->isDueReview);
    Event::assertDispatched(QuizCompleted::class, static fn (QuizCompleted $event): bool => ! $event->isDueReview);
});

test('after reporting a question the student is still on the same step', function (): void {
    ['student' => $student, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();

    $this->actingAs($student)
        ->post(route('study-plans.questions.report', ['studyPlan' => $plan, 'question' => $question]), ['reason' => 'Refuso'])
        ->assertRedirect(route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]))
        ->assertSessionHas('success');
});

test('the score is written the Italian way and the quiz can be tried again', function (): void {
    ['student' => $student, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    $others = collect([2, 3])->map(fn (int $position): Question => Question::factory()->withOptions(['Si', 'No'], 'Si')
        ->create(['quiz_id' => $question->quiz_id, 'position' => $position]));

    $this->actingAs($student)
        ->post(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]), [
            'answers' => [$question->id => 'Si'] + $others->mapWithKeys(fn (Question $other): array => [$other->id => 'No'])->all(),
        ])
        ->assertSessionHas('warning', 'Quiz completato con 33,3% (1/3 risposte corrette). Ripassa e riprova!');

    $this->get(route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]))->assertOk()
        ->assertSee('Risultato del tentativo: 1 su 3 (33,3%)')
        ->assertSee('Riprova il quiz');
});

test('after a quiz is passed the next step is next to the result, then it is the next review of today', function (): void {
    ['student' => $student, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    $page = route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]);
    $pass = fn () => $this->actingAs($student)
        ->post(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]), ['answers' => [$question->id => 'Si']])
        ->assertRedirect($page);

    $this->travelTo('2026-12-01 10:00:00');
    $pass();
    $this->get($page)->assertOk()->assertSeeInOrder(['Quiz superato.', 'Prossimo ripasso il 4 dicembre.', 'Torna alla dashboard', 'Rifai il quiz']);

    // Another plan has a review due on the same day: the student goes on from here.
    $otherPlan = StudyPlan::factory()->create(['course_id' => $plan->course_id, 'title' => 'Altro piano']);
    $otherItem = StudyPlanItem::factory()->create(['study_plan_id' => $otherPlan->id, 'position' => 1]);
    $this->get(route('study-plans.show', $otherPlan))->assertOk();
    StudyPlanItemState::query()->where('study_plan_item_id', $otherItem->id)->update(['next_review_date' => '2026-12-04 09:00:00']);

    $this->travelTo('2026-12-04 10:00:00');
    $pass();
    $this->get($page)->assertOk()
        ->assertSeeInOrder(['Quiz superato.', 'Fai il prossimo ripasso', 'Altro piano'])
        ->assertSee(e(route('study-plans.show', ['studyPlan' => $otherPlan, 'item' => $otherItem->id])), false);

    StudyPlanItemState::query()->where('study_plan_item_id', $otherItem->id)->update(['next_review_date' => null]);
    $pass();
    $this->get($page)->assertOk()->assertDontSee('Fai il prossimo ripasso')->assertSee('Torna alla dashboard');
});

test('the quiz opens when the file is completed, and the student stays there to do it', function (): void {
    ['author' => $author, 'plan' => $plan, 'item' => $item, 'question' => $question] = singleQuestionPlan();
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 2]);
    $classmate = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $classmate->id, 'course_id' => $plan->course_id]);
    $page = route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]);
    $submit = route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]);
    $complete = route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item]);

    $this->actingAs($classmate)->get($page)->assertOk()
        ->assertSee('Il quiz si apre quando completi il file')
        ->assertDontSee($question->prompt)
        ->assertDontSee('Invia risposte quiz')
        ->assertDontSee('Segnala un errore in una domanda');
    $this->postJson($submit, ['answers' => [$question->id => 'Si']])->assertForbidden();
    expect(QuizAttempt::query()->count())->toBe(0);

    $this->post($complete)->assertRedirect($page.'#quiz')->assertSessionHas('success', 'File completato! Ora puoi fare il quiz, e il passaggio successivo è sbloccato.');
    $this->get($page)->assertOk()->assertSee('Invia risposte quiz')->assertDontSee('Il quiz si apre quando');
    // Opened again later the plan is on the next file: the index remembers the quiz left behind.
    $this->get(route('study-plans.show', $plan))->assertOk()->assertSee('Quiz da fare');
    $this->postJson($submit, ['answers' => [$question->id => 'Si']])->assertOk()->assertJson(['passed' => true]);
    $this->get($page)->assertDontSee('Quiz da fare');

    // Who wrote the plan can correct its questions without studying the file first.
    $this->actingAs($author)->get($page)->assertOk()->assertSee('Il quiz si apre quando completi il file')->assertSee('Correggi una domanda');
});
