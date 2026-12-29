<?php

declare(strict_types=1);

use App\Enums\FileFormat;
use App\Enums\QuestionType;
use App\Enums\StudyItemStatus;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\StoredFile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('enrolled student can create a StudyPlan atomically with optional quizzes and initial sequential unlock state', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $material1 = Material::factory()->create(['course_id' => $course->id, 'title' => 'Capitolo 1']);
    $material2 = Material::factory()->create(['course_id' => $course->id, 'title' => 'Capitolo 2']);

    $this->actingAs($student)
        ->get(route('study-plans.create'))
        ->assertOk()
        ->assertSee($course->name);

    $response = $this->actingAs($student)->post(route('study-plans.store'), [
        'course_id' => $course->id,
        'title' => 'Percorso Analisi I',
        'description' => 'Ripasso completo del semestre.',
        'spaced_retrieval_enabled' => true,
        'is_public' => true,
        'items' => [
            [
                'material_id' => $material1->id,
                'title' => 'Lezione 1 - Limiti',
                'quiz' => [
                    'title' => 'Verifica Limiti',
                    'questions' => [
                        [
                            'type' => QuestionType::MultipleChoice->value,
                            'prompt' => 'Quanto vale lim_{x->0} sin(x)/x?',
                            'options' => ['0', '1', 'Infinito'],
                            'correct_answer' => '1',
                        ],
                    ],
                ],
            ],
            [
                'material_id' => $material2->id,
                'title' => 'Lezione 2 - Derivate',
            ],
        ],
    ]);

    $plan = StudyPlan::query()->with(['items.quiz.questions'])->firstOrFail();

    $response->assertRedirect(route('study-plans.show', $plan));

    expect($plan->author_id)->toBe($student->id)
        ->and($plan->spaced_retrieval_enabled)->toBeTrue()
        ->and($plan->items)->toHaveCount(2)
        ->and($plan->items[0]->quiz)->not->toBeNull()
        ->and($plan->items[0]->quiz?->questions)->toHaveCount(1)
        ->and($plan->items[1]->quiz)->toBeNull();

    $progress = StudyPlanProgress::query()
        ->with('itemStates')
        ->where('study_plan_id', $plan->id)
        ->where('user_id', $student->id)
        ->firstOrFail();

    $statesByItem = $progress->itemStates->keyBy('study_plan_item_id');

    expect($statesByItem[$plan->items[0]->id]->status)->toBe(StudyItemStatus::Unlocked)
        ->and($statesByItem[$plan->items[1]->id]->status)->toBe(StudyItemStatus::Locked);
});

test('transactional rollback prevents partial StudyPlan persistence when nested quiz payload is invalid', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);

    $this->actingAs($student)
        ->from(route('study-plans.create'))
        ->post(route('study-plans.store'), [
            'course_id' => $course->id,
            'title' => 'Piano Fallito',
            'items' => [
                [
                    'material_id' => $material->id,
                    'quiz' => [
                        'title' => 'Quiz Invalido',
                        'questions' => [
                            [
                                'type' => QuestionType::MultipleChoice->value,
                                'prompt' => 'Domanda rotta?',
                                'options' => ['A', 'B'],
                                'correct_answer' => 'Z_NON_PRESENTE',
                            ],
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect(route('study-plans.create'))
        ->assertSessionHasErrors('items.0.quiz.questions.0.correct_answer');

    expect(StudyPlan::query()->count())->toBe(0)
        ->and(StudyPlanItem::query()->count())->toBe(0)
        ->and(Quiz::query()->count())->toBe(0);
});

test('unenrolled student cannot create StudyPlan and cross-course materials are rejected', function (): void {
    $courseA = Course::factory()->create();
    $courseB = Course::factory()->create();
    $student = User::factory()->create();
    $materialA = Material::factory()->create(['course_id' => $courseA->id]);
    $materialB = Material::factory()->create(['course_id' => $courseB->id]);

    $this->actingAs($student)->post(route('study-plans.store'), [
        'course_id' => $courseA->id,
        'title' => 'Non iscritto',
        'items' => [['material_id' => $materialA->id]],
    ])->assertForbidden();

    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $courseA->id]);

    $this->actingAs($student)
        ->from(route('study-plans.create'))
        ->post(route('study-plans.store'), [
            'course_id' => $courseA->id,
            'title' => 'Materiale altro corso',
            'items' => [['material_id' => $materialB->id]],
        ])
        ->assertSessionHasErrors('items.0.material_id');
});

test('enrolled peer can clone a public StudyPlan with deep-copied items and quizzes, while non-authors cannot edit or delete', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $source = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'title' => 'Piano Originale',
        'is_public' => true,
    ]);
    $item1 = StudyPlanItem::factory()->create(['study_plan_id' => $source->id, 'position' => 1]);
    $item2 = StudyPlanItem::factory()->create(['study_plan_id' => $source->id, 'position' => 2]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item1->id]);
    Question::factory()->create(['quiz_id' => $quiz->id, 'position' => 1]);

    // Peer cannot update or delete author's plan
    $this->actingAs($peer)->patch(route('study-plans.update', $source), ['title' => 'Hack'])->assertForbidden();
    $this->actingAs($peer)->delete(route('study-plans.destroy', $source))->assertForbidden();

    // Author cannot clone own plan
    $this->actingAs($author)->post(route('study-plans.clone', $source))->assertForbidden();

    // Peer clones public plan
    $response = $this->actingAs($peer)->post(route('study-plans.clone', $source));

    $cloned = StudyPlan::query()
        ->with('items.quiz.questions')
        ->where('author_id', $peer->id)
        ->firstOrFail();

    $response->assertRedirect(route('study-plans.show', $cloned));

    expect($cloned->source_study_plan_id)->toBe($source->id)
        ->and($cloned->is_public)->toBeFalse()
        ->and($cloned->items)->toHaveCount(2)
        ->and($cloned->items[0]->quiz?->questions)->toHaveCount(1);

    $clonedStates = StudyPlanItemState::query()
        ->whereHas('progress', static fn ($q) => $q->where('study_plan_id', $cloned->id)->where('user_id', $peer->id))
        ->orderBy('study_plan_item_id')
        ->get();

    expect($clonedStates)->toHaveCount(2)
        ->and($clonedStates[0]->status)->toBe(StudyItemStatus::Unlocked)
        ->and($clonedStates[1]->status)->toBe(StudyItemStatus::Locked);

    // Author can update and delete own plan
    $this->actingAs($author)
        ->patch(route('study-plans.update', $source), [
            'title' => 'Piano Aggiornato',
            'spaced_retrieval_enabled' => false,
            'is_public' => true,
        ])
        ->assertRedirect(route('study-plans.show', $source));

    expect($source->fresh()?->title)->toBe('Piano Aggiornato')
        ->and($source->fresh()?->spaced_retrieval_enabled)->toBeFalse();

    $this->actingAs($author)
        ->delete(route('study-plans.destroy', $source))
        ->assertRedirect(route('dashboard'));

    expect(StudyPlan::query()->whereKey($source->id)->exists())->toBeFalse()
        ->and($cloned->fresh()?->source_study_plan_id)->toBeNull();
});

test('a plan is made of PDF files only: others are not offered and the server refuses them', function (): void {
    $student = User::factory()->create();
    $course = Course::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $pdf = Material::factory()->create(['course_id' => $course->id, 'title' => 'Dispensa in PDF']);
    $word = Material::factory()->create([
        'course_id' => $course->id,
        'title' => 'Appunti in Word',
        'stored_file_id' => StoredFile::factory()->format(FileFormat::Docx),
    ]);
    $form = static fn (Material $material): array => [
        'course_id' => $course->id,
        'title' => 'Piano di prova',
        'items' => [['material_id' => $material->id]],
    ];

    $this->actingAs($student)->get(route('study-plans.create'))->assertOk()
        ->assertSee('Dispensa in PDF')->assertDontSee('Appunti in Word');

    $this->post(route('study-plans.store'), $form($word))
        ->assertSessionHasErrors(['items.0.material_id' => 'Scegli solo materiali PDF di questo insegnamento.']);
    expect(StudyPlan::query()->count())->toBe(0);

    $this->post(route('study-plans.store'), $form($pdf))->assertSessionHasNoErrors();
    expect(StudyPlan::query()->count())->toBe(1);
});

test('the editor starts from a course that has materials and says how many each one has', function (): void {
    $student = User::factory()->create();
    [$empty, $full] = Course::factory()->count(2)->sequence(['name' => 'Algebra', 'code' => 'ALG'], ['name' => 'Zoologia', 'code' => 'ZOO'])->create()->all();
    foreach ([$empty, $full] as $course) {
        CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    }

    $this->actingAs($student)->get(route('study-plans.create'))->assertOk()->assertViewHas('selectedCourseId', $empty->id);

    Material::factory()->count(2)->create(['course_id' => $full->id]);
    $this->get(route('study-plans.create'))->assertOk()
        ->assertViewHas('selectedCourseId', $full->id)
        ->assertSeeInOrder(['Algebra (ALG), nessun PDF', 'Zoologia (ZOO), 2 PDF']);
    $this->get(route('study-plans.create', ['course' => $empty->id]))->assertViewHas('selectedCourseId', $empty->id);
});

test('the editor does not save on Enter and offers back what is removed', function (): void {
    $student = User::factory()->create();
    $course = Course::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    Material::factory()->create(['course_id' => $course->id]);

    // A saved plan cannot change its files: Enter in the title of a step must not save half of it.
    $this->actingAs($student)->get(route('study-plans.create'))->assertOk()
        ->assertSee('x-on:keydown.enter="$event.target.matches(\'input\') && $event.preventDefault()"', false)
        ->assertSee('id="give-back"', false)
        ->assertSee('Ripristina');
});
