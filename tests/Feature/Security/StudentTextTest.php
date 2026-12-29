<?php

declare(strict_types=1);

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\StudyPlan;
use App\Models\Thread;
use App\Models\User;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->course = Course::factory()->create();
    $this->student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    $this->actingAs($this->student);
});

test('a discussion keeps the HTML it talks about and every page shows it as text', function (): void {
    $title = 'A cosa serve <table> rispetto a <div>?';
    $body = "Ho scritto questo:\n<form action=\"/cerca\"><input name=\"q\" onfocus=\"avvia()\"></form>\n<script>alert(1)</script>";

    $this->post(route('community.store'), ['course_id' => $this->course->id, 'title' => $title, 'body' => $body])->assertRedirect();
    $thread = Thread::query()->firstOrFail();
    $this->post(route('community.reply', $thread), ['body' => 'Usa <table> per i dati: <td>1</td>'])->assertRedirect();

    expect($thread->title)->toBe($title)
        ->and($thread->body)->toBe($body)
        ->and($thread->replies()->value('body'))->toBe('Usa <table> per i dati: <td>1</td>');

    foreach ([route('community.show', $thread), route('community.index'), route('community.index', ['q' => '<table>'])] as $page) {
        $this->get($page)->assertOk()
            ->assertSee($title)
            ->assertDontSee('serve <table>', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertDontSee('onfocus="avvia()"', false);
    }

    $this->get(route('community.index', ['q' => '<video>']))->assertOk()->assertDontSee($title);
});

test('a quiz about HTML can be written and answered', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $material = Material::factory()->create(['course_id' => $this->course->id]);

    $this->post(route('study-plans.store'), [
        'course_id' => $this->course->id,
        'title' => 'Basi di HTML',
        'items' => [[
            'material_id' => $material->id,
            'quiz' => [
                'title' => 'Le tabelle',
                'questions' => [[
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => 'Quale tag sta fuori da <tr>?',
                    'options' => ['<td>', '<table>', '<th>'],
                    'correct_answer' => '<table>',
                ]],
            ],
        ]],
    ])->assertSessionHasNoErrors();

    $plan = StudyPlan::query()->with('items.quiz.questions.questionOptions')->firstOrFail();
    $question = $plan->items[0]->quiz->questions[0];

    expect($question->prompt)->toBe('Quale tag sta fuori da <tr>?')
        ->and($question->questionOptions->pluck('label')->all())->toBe(['<td>', '<table>', '<th>']);

    $this->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $plan->items[0]]))
        ->assertOk();

    $this->postJson(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $plan->items[0]]), [
        'answers' => [$question->id => '<table>'],
    ])->assertOk()->assertJson(['passed' => true]);
});

test('control characters are always removed, and names are still cleaned of markup', function (): void {
    $this->post(route('community.store'), [
        'course_id' => $this->course->id,
        'title' => "Titolo\x00 con <b>\x07",
        'body' => 'Testo abbastanza lungo.',
    ])->assertRedirect();

    $this->patch(route('identity.profile.update'), [
        'name' => '<b>Mario</b> Rossi',
        'username' => $this->student->username,
    ]);

    expect(Thread::query()->value('title'))->toBe('Titolo con <b>')
        ->and($this->student->fresh()->name)->toBe('Mario Rossi');
});
