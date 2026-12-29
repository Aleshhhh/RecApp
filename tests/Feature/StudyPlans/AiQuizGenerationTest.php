<?php

declare(strict_types=1);

use App\Contracts\FileStorageContract;
use App\Contracts\QuizGeneratorInterface;
use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\StudyPlans\AiQuizGenerator;
use App\Services\StudyPlans\ManualQuizGenerator;
use App\Services\StudyPlans\StudyPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function configureAiQuiz(
    bool $enabled = true,
    string $driver = 'manual',
    string $baseUrl = 'https://ai.example.test/v1',
    ?string $apiKey = 'sk-test-feature',
    string $model = 'gpt-4o-mini',
): void {
    config()->set('services.ai_quiz.enabled', $enabled);
    config()->set('services.ai_quiz.driver', $driver);
    config()->set('services.ai_quiz.base_url', $baseUrl);
    config()->set('services.ai_quiz.api_key', $apiKey);
    config()->set('services.ai_quiz.model', $model);
    config()->set('services.ai_quiz.timeout_seconds', 15);

    app()->instance(FileStorageContract::class, Mockery::mock(FileStorageContract::class, ['pageTexts' => []]));
}

test('enrolled student generates AI quiz draft and saves study plan with 4-option MCQ, open-ended, and empty optional options', function (): void {
    configureAiQuiz(enabled: true);

    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'questions' => [
                            [
                                'type' => 'multiple_choice',
                                'prompt' => 'Qual è la derivata di sin(x)?',
                                'options' => ['cos(x)', '-cos(x)', 'sin(x)', '-sin(x)'],
                                'correct_answer' => 'cos(x)',
                                'explanation' => 'La derivata fondamentale del seno è il coseno.',
                            ],
                            [
                                'type' => 'open_ended',
                                'prompt' => 'Enuncia il teorema di Lagrange.',
                                'options' => null,
                                'correct_answer' => 'Esiste c in (a,b) tale che f\'(c) = (f(b)-f(a))/(b-a).',
                                'explanation' => 'Richiede continuità su [a,b] e derivabilità su (a,b).',
                            ],
                        ],
                    ], JSON_THROW_ON_ERROR),
                ],
            ]],
        ], 200),
    ]);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id, 'title' => 'Calcolo differenziale']);

    $draftResponse = $this->actingAs($student)->postJson(route('study-plans.quiz.generate-ai'), [
        'material_id' => $material->id,
        'question_count' => 2,
        'difficulty' => 'intermedio',
        'include_open_ended' => true,
        'focus_notes' => 'Derivate e teoremi fondamentali',
    ]);

    $draftResponse->assertOk()
        ->assertJsonPath('suggested_title', 'Verifica AI: Calcolo differenziale')
        ->assertJsonCount(2, 'questions')
        ->assertJsonPath('questions.0.type', 'multiple_choice')
        ->assertJsonCount(4, 'questions.0.options')
        ->assertJsonPath('questions.0.correct_answer', 'cos(x)')
        ->assertJsonPath('questions.0.explanation', 'La derivata fondamentale del seno è il coseno.')
        ->assertJsonPath('questions.1.type', 'open_ended')
        ->assertJsonPath('questions.1.options', null);

    /** @var list<array{type: string, prompt: string, options: list<string>|null, correct_answer: string, explanation: string|null}> $questions */
    $questions = $draftResponse->json('questions');

    // Add a 3rd question with empty optional options to verify nullable option validation.
    $questions[] = [
        'type' => 'multiple_choice',
        'prompt' => 'Quanto vale la derivata di una costante?',
        'options' => ['0', '1', '', null],
        'correct_answer' => '0',
        'explanation' => 'Una costante ha variazione nulla.',
    ];

    $storeResponse = $this->actingAs($student)->post(route('study-plans.store'), [
        'course_id' => $course->id,
        'title' => 'Piano Analisi con Quiz AI',
        'items' => [
            [
                'material_id' => $material->id,
                'title' => 'Lezione Derivate',
                'quiz' => [
                    'title' => (string) $draftResponse->json('suggested_title'),
                    'questions' => $questions,
                ],
            ],
        ],
    ]);

    $plan = StudyPlan::query()->with(['items.quiz.questions.questionOptions'])->firstOrFail();

    $storeResponse->assertRedirect(route('study-plans.show', $plan));

    $savedQuestions = $plan->items[0]->quiz?->questions;
    expect($savedQuestions)->toHaveCount(3)
        ->and($savedQuestions[0]->type)->toBe(QuestionType::MultipleChoice)
        ->and($savedQuestions[0]->questionOptions)->toHaveCount(4)
        ->and($savedQuestions[0]->explanation)->toBe('La derivata fondamentale del seno è il coseno.')
        ->and($savedQuestions[1]->type)->toBe(QuestionType::OpenEnded)
        ->and($savedQuestions[2]->questionOptions)->toHaveCount(2);
});

test('the text of the PDF reaches the model, and the page knows when there was none to read', function (): void {
    configureAiQuiz();
    Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => json_encode(['questions' => [
        ['type' => 'open_ended', 'prompt' => 'Che cosa numera TCP?', 'correct_answer' => 'I byte.'],
    ]], JSON_THROW_ON_ERROR)]]]])]);

    $student = User::factory()->create();
    $material = Material::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $material->course_id]);

    $storage = Mockery::mock(FileStorageContract::class);
    $storage->shouldReceive('pageTexts')->twice()->with($material->storedFile->storage_path)->andReturn(['TCP numera i byte, non i segmenti.'], []);
    app()->instance(FileStorageContract::class, $storage);

    foreach ([true, false] as $readsMaterial) {
        $this->actingAs($student)->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
            ->assertOk()
            ->assertJsonPath('reads_material', $readsMaterial);

        $sent = Http::recorded()->last()[0]->data()['messages'][1]['content'];
        expect(str_contains($sent, 'TCP numera i byte, non i segmenti.'))->toBe($readsMaterial);
    }
});

test('guests are rejected from AI quiz generation endpoint', function (): void {
    $material = Material::factory()->create();

    $this->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
        ->assertUnauthorized();

    $this->post(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
        ->assertRedirect(route('identity.login'));
});

test('unenrolled students and archived courses are forbidden from AI quiz generation', function (): void {
    configureAiQuiz(enabled: true);
    Http::fake();

    $course = Course::factory()->create();
    $unenrolled = User::factory()->create();
    $material = Material::factory()->create(['course_id' => $course->id]);

    $this->actingAs($unenrolled)
        ->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
        ->assertForbidden();

    $archivedCourse = Course::factory()->create();
    CourseArchive::factory()->create(['course_id' => $archivedCourse->id]);
    $enrolled = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $enrolled->id, 'course_id' => $archivedCourse->id]);
    $archivedMaterial = Material::factory()->create(['course_id' => $archivedCourse->id]);

    $this->actingAs($enrolled)
        ->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $archivedMaterial->id])
        ->assertForbidden();

    Http::assertNothingSent();
});

test('AI quiz generation validates input constraints', function (): void {
    configureAiQuiz(enabled: true);
    Http::fake();

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);

    $this->actingAs($student)
        ->postJson(route('study-plans.quiz.generate-ai'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['material_id']);

    $this->actingAs($student)
        ->postJson(route('study-plans.quiz.generate-ai'), [
            'material_id' => $material->id,
            'question_count' => 20,
            'difficulty' => 'estrema',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['question_count', 'difficulty']);

    Http::assertNothingSent();
});

test('AI quiz generation returns 503 when feature is disabled', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);

    Http::fake();

    configureAiQuiz(enabled: false, apiKey: 'sk-ignored');

    $this->actingAs($student)
        ->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
        ->assertStatus(503)
        ->assertJsonPath('message', 'La generazione automatica dei quiz con AI non è attiva in questo ambiente.');

    Http::assertNothingSent();
});

test('AI quiz generation returns 503 when enabled with empty API key', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);

    Http::fake();

    configureAiQuiz(enabled: true, apiKey: '');

    $this->actingAs($student)
        ->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
        ->assertStatus(503)
        ->assertJsonPath('message', 'Il servizio di generazione quiz AI non è configurato correttamente (chiave API o endpoint mancante).');

    Http::assertNothingSent();
});

test('AI quiz generation surfaces upstream HTTP 500 as explicit 502 error', function (): void {
    configureAiQuiz(enabled: true);

    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response(['error' => 'boom'], 500),
    ]);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);

    $this->actingAs($student)
        ->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
        ->assertStatus(502)
        ->assertJsonPath('message', 'Il provider AI esterno ha restituito un errore HTTP 500.');
});

test('AI quiz generation endpoint enforces per-user rate limit of 5 requests per minute', function (): void {
    configureAiQuiz(enabled: true);

    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'questions' => [[
                            'type' => 'open_ended',
                            'prompt' => 'Definisci un grafo connesso.',
                            'options' => null,
                            'correct_answer' => 'Esiste un cammino tra ogni coppia di vertici.',
                        ]],
                    ], JSON_THROW_ON_ERROR),
                ],
            ]],
        ], 200),
    ]);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($student)
            ->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
            ->assertOk();
    }

    $this->actingAs($student)
        ->postJson(route('study-plans.quiz.generate-ai'), ['material_id' => $material->id])
        ->assertTooManyRequests();
});

test('QuizGeneratorInterface swaps cleanly between manual and AI drivers via config', function (): void {
    configureAiQuiz(enabled: false, driver: 'manual');
    expect(app(QuizGeneratorInterface::class))->toBeInstanceOf(ManualQuizGenerator::class);

    configureAiQuiz(enabled: true, driver: 'ai');
    expect(app(QuizGeneratorInterface::class))->toBeInstanceOf(AiQuizGenerator::class);

    Http::fake();

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $material = Material::factory()->create(['course_id' => $course->id]);

    $plan = app(StudyPlanService::class)->create($student, [
        'course_id' => $course->id,
        'title' => 'Piano con driver AI attivo',
        'items' => [
            [
                'material_id' => $material->id,
                'quiz' => [
                    'title' => 'Quiz revisionato',
                    'questions' => [
                        [
                            'type' => 'open_ended',
                            'prompt' => 'Cos\'è la normalizzazione 3NF?',
                            'correct_answer' => 'Elimina le dipendenze transitive tra attributi non chiave.',
                        ],
                    ],
                ],
            ],
        ],
    ]);

    Http::assertNothingSent();

    expect($plan->items()->with('quiz.questions')->firstOrFail()->quiz?->questions)->toHaveCount(1);
});

test('study plan editor renders the AI box only when the function is enabled', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    Material::factory()->create(['course_id' => $course->id]);

    configureAiQuiz(enabled: true);

    $this->actingAs($student)
        ->get(route('study-plans.create'))
        ->assertOk()
        ->assertSee('Genera bozza con AI')
        ->assertSee('Genera domande con AI');

    configureAiQuiz(enabled: false);

    $this->actingAs($student)
        ->get(route('study-plans.create'))
        ->assertOk()
        ->assertDontSee('Genera bozza con AI')
        ->assertDontSee('Genera domande con AI');
});
