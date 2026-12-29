<?php

declare(strict_types=1);

use App\Contracts\FileStorageContract;
use App\Enums\MaterialType;
use App\Enums\QuestionType;
use App\Enums\StudyItemStatus;
use App\Events\QuizCompleted;
use App\Events\StudyFileCompleted;
use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\Course;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\QuestionReport;
use App\Models\StoredFile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\SystemEventLog;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
});

test('end-to-end study flow from registration and Silo upload through study plan, sequential PDF unlock, quiz grading, spaced retrieval review and dashboard indicators', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration): string => sprintf(
            'https://silo.local/recapp/%s?expires=%d&X-Amz-Signature=e2etest',
            ltrim($path, '/'),
            $expiration->getTimestamp(),
        ),
    );

    Event::fake([StudyFileCompleted::class, QuizCompleted::class]);

    // 1. Setup Politecnico di Bari degree program & course and register student
    $program = DegreeProgram::factory()->create([
        'code' => 'L8-E2E',
        'name' => 'Ingegneria Informatica',
    ]);
    $course = Course::factory()->create([
        'degree_program_id' => $program->id,
        'code' => 'INF-E2E',
        'name' => 'Ingegneria del Software',
        'year_of_study' => 1,
        'is_active' => true,
    ]);

    Mail::fake();

    $this->post(route('identity.register.submit'), [
        'first' => 'Elena',
        'last' => 'Verdi',
        'username' => 'elena.verdi',
        'email' => 'e.verdi@studenti.poliba.it',
        'password' => 'Sicura2026!',
        'password_confirmation' => 'Sicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
        'enrollment_year' => 2025,
        'accept' => '1',
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $this->get($verificationUrl)->assertRedirect(route('dashboard'));

    /** @var User $student */
    $student = User::query()->where('email', 'e.verdi@studenti.poliba.it')->firstOrFail();
    $this->actingAs($student);

    // 2. Upload 2 real PDF files via FileStorageContract (SiloFileStorageService)
    Process::fake(['*' => Process::result("Pages:           12\n")]);
    $storageService = app(FileStorageContract::class);
    $materials = [];

    foreach ([1 => 'Lezione 1 - Architettura', 2 => 'Lezione 2 - Testing'] as $index => $title) {
        $tmpFile = tempnam(sys_get_temp_dir(), 'recapp_e2e_pdf_');
        expect($tmpFile)->not->toBeFalse();
        file_put_contents((string) $tmpFile, pdfWithPages(12));

        $uploaded = new UploadedFile((string) $tmpFile, sprintf('lezione_%d.pdf', $index), 'application/pdf', null, true);
        $dto = $storageService->store($uploaded, $student->id, 'materials');

        $storedFile = StoredFile::query()->create([
            'uuid' => $dto->uuid,
            'uploader_id' => $student->id,
            'disk' => $dto->disk,
            'storage_path' => $dto->storagePath,
            'original_name' => $dto->originalName,
            'format' => $dto->format,
            'size_bytes' => $dto->sizeBytes,
        ]);

        $materials[$index] = Material::query()->create([
            'course_id' => $course->id,
            'author_id' => $student->id,
            'stored_file_id' => $storedFile->id,
            'title' => $title,
            'type' => MaterialType::Notes,
            'academic_year' => '2025/2026',
        ]);
    }

    // 3. Create a StudyPlan atomically with Spaced Retrieval enabled + MCQ & OpenEnded quiz on item 1
    $createResponse = $this->postJson(route('study-plans.store'), [
        'course_id' => $course->id,
        'title' => 'Percorso Completo Ingegneria del Software',
        'description' => 'Studio sequenziale con quiz e ripasso dilazionato.',
        'spaced_retrieval_enabled' => true,
        'is_public' => true,
        'items' => [
            [
                'material_id' => $materials[1]->id,
                'title' => 'Modulo 1 - Architettura',
                'quiz' => [
                    'title' => 'Verifica Modulo 1',
                    'questions' => [
                        [
                            'type' => QuestionType::MultipleChoice->value,
                            'prompt' => 'Quale principio impone di non nascondere le eccezioni?',
                            'options' => ['Fail-Fast', 'Silent Fallback', 'Lazy Catch'],
                            'correct_answer' => 'Fail-Fast',
                            'explanation' => 'Gli errori devono emergere in modo esplicito.',
                        ],
                        [
                            'type' => QuestionType::OpenEnded->value,
                            'prompt' => 'Spiega il ruolo dei contratti condivisi tra aree.',
                            'correct_answer' => 'Disaccoppiano i servizi tra aree parallele.',
                        ],
                    ],
                ],
            ],
            [
                'material_id' => $materials[2]->id,
                'title' => 'Modulo 2 - Testing',
            ],
        ],
    ])->assertCreated();

    $planId = (int) $createResponse->json('id');
    /** @var StudyPlan $plan */
    $plan = StudyPlan::query()->with(['items.quiz.questions'])->findOrFail($planId);
    /** @var StudyPlanItem $item1 */
    $item1 = $plan->items[0];
    /** @var StudyPlanItem $item2 */
    $item2 = $plan->items[1];
    $mcqQuestion = $item1->quiz->questions[0];
    $openQuestion = $item1->quiz->questions[1];

    // 4. Open player & verify server-side sequential unlock authority
    $this->get(route('study-plans.show', $plan))
        ->assertOk()
        ->assertSee('Percorso Completo Ingegneria del Software');

    $this->getJson(route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $item2]))
        ->assertForbidden();

    $this->getJson(route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $item1]))
        ->assertOk()
        ->assertJsonStructure(['item_id', 'url']);

    $this->postJson(route('study-plans.items.page', ['studyPlan' => $plan, 'item' => $item1]), ['page' => 6])
        ->assertOk()
        ->assertJsonPath('last_page_viewed', 6);

    $this->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item1]), ['page' => 12])
        ->assertOk()
        ->assertJsonPath('next_unlocked_item_id', $item2->id)
        ->assertJsonPath('completion_percentage', 50);

    Event::assertDispatched(StudyFileCompleted::class, static fn (StudyFileCompleted $e): bool => $e->userId === $student->id && $e->studyPlanItemId === $item1->id);

    // 5. Submit quiz (<1s) and verify Spaced Retrieval scheduling + QuizCompleted event
    $start = microtime(true);
    $quizResponse = $this->postJson(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item1]), [
        'answers' => [
            (string) $mcqQuestion->id => 'Fail-Fast',
            (string) $openQuestion->id => [
                'response' => 'Separano le interfacce dalle implementazioni concrete.',
                'self_verified_correct' => true,
            ],
        ],
    ])->assertOk();
    $elapsedSeconds = microtime(true) - $start;

    expect($elapsedSeconds)->toBeLessThan(1.0);
    $quizResponse
        ->assertJsonPath('score_percentage', 100)
        ->assertJsonPath('passed', true);

    $nextReviewIso = (string) $quizResponse->json('next_review_date');
    expect($nextReviewIso)->not->toBe('');

    Event::assertDispatched(QuizCompleted::class, static fn (QuizCompleted $e): bool => $e->userId === $student->id && $e->passed === true && $e->scorePercentage === 100.0);

    // 6. Report a question and verify audit log
    $this->postJson(route('study-plans.questions.report', ['studyPlan' => $plan, 'question' => $mcqQuestion]), [
        'reason' => 'Refuso minore nella spiegazione',
        'details' => 'Aggiungere riferimento a RNF-2.1.',
    ])->assertCreated();

    expect(QuestionReport::query()->where('question_id', $mcqQuestion->id)->exists())->toBeTrue()
        ->and(SystemEventLog::query()->where('event_type', 'study_plans.question_reported')->exists())->toBeTrue();

    // 7. Advance time past next_review_date and verify Learning Dashboard reflects due Spaced Retrieval review & progress
    $future = CarbonImmutable::parse($nextReviewIso)->addHour();
    Carbon::setTestNow($future);
    CarbonImmutable::setTestNow($future);

    $this->getJson(route('dashboard'))
        ->assertOk()
        ->assertJsonPath('summary.completed_files_count', 1)
        ->assertJsonPath('summary.passed_quizzes_count', 1)
        ->assertJsonPath('summary.overall_quiz_average', 100)
        ->assertJsonPath('summary.active_plans_count', 1)
        ->assertJsonPath('summary.completed_plans_count', 0)
        ->assertJsonPath('summary.due_reviews_count', 1)
        ->assertJsonPath('in_progress_plans.0.completion_percentage', 50)
        ->assertJsonPath('due_reviews.0.item_id', $item1->id);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Ciao, Elena!')
        ->assertSee('Ripassi Spaced Retrieval in scadenza')
        ->assertSee('Lezione 1 - Architettura')
        ->assertSee('Percorso Completo Ingegneria del Software');

    // 8. Complete item 2 (now unlocked) -> 100% completion -> moves from in_progress to completed_plans on dashboard
    $this->getJson(route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $item2]))
        ->assertOk();

    $this->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item2]), ['page' => 12])
        ->assertOk()
        ->assertJsonPath('completion_percentage', 100)
        ->assertJsonPath('next_unlocked_item_id', null);

    $progress = StudyPlanProgress::query()
        ->where('study_plan_id', $plan->id)
        ->where('user_id', $student->id)
        ->firstOrFail();

    expect($progress->isCompleted())->toBeTrue()
        ->and(StudyPlanItemState::query()->where('study_plan_progress_id', $progress->id)->where('status', StudyItemStatus::Completed->value)->count())->toBe(2);

    $this->getJson(route('dashboard'))
        ->assertOk()
        ->assertJsonPath('summary.completed_files_count', 2)
        ->assertJsonPath('summary.completed_plans_count', 1)
        ->assertJsonCount(0, 'in_progress_plans')
        ->assertJsonCount(1, 'completed_plans');
});
