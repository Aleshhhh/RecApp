<?php

declare(strict_types=1);

use App\Contracts\FileStorageContract;
use App\Enums\StudyItemStatus;
use App\Events\StudyFileCompleted;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('enrolled student can view StudyPlan player while unenrolled peer receives 403', function (): void {
    $course = Course::factory()->create();
    $enrolled = User::factory()->create();
    $outsider = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $enrolled->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create(['course_id' => $course->id, 'is_public' => true]);
    $item1 = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1, 'title' => 'Dispensa 1']);
    $item2 = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 2, 'title' => 'Dispensa 2']);

    $this->actingAs($outsider)
        ->get(route('study-plans.show', $plan))
        ->assertForbidden();

    $this->actingAs($enrolled)
        ->get(route('study-plans.show', $plan))
        ->assertOk()
        ->assertViewIs('study-plans.player')
        ->assertSee($plan->title)
        ->assertSee($item1->title)
        ->assertSee($item2->title)
        ->assertSee('Bloccato');
});

test('server-side unlock blocks locked items on PDF URL, page tracking and completion', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $lockedItem = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 2]);

    $this->actingAs($student)
        ->getJson(route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $lockedItem]))
        ->assertForbidden();

    $this->actingAs($student)
        ->postJson(route('study-plans.items.page', ['studyPlan' => $plan, 'item' => $lockedItem]), ['page' => 5])
        ->assertForbidden();

    $this->actingAs($student)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $lockedItem]))
        ->assertForbidden();
});

test('completing items sequentially unlocks the next item, updates completion percentage and dispatches StudyFileCompleted once', function (): void {
    Event::fake([StudyFileCompleted::class]);

    $storageMock = Mockery::mock(FileStorageContract::class);
    $storageMock->shouldReceive('temporaryUrl')
        ->twice()
        ->andReturn('https://silo.local/signed/test.pdf');
    app()->instance(FileStorageContract::class, $storageMock);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $file1 = StoredFile::factory()->create(['storage_path' => 'materials/test-1.pdf', 'page_count' => 150]);
    $mat1 = Material::factory()->create(['course_id' => $course->id, 'stored_file_id' => $file1->id]);
    $mat2 = Material::factory()->create(['course_id' => $course->id]);

    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    $item1 = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'material_id' => $mat1->id, 'position' => 1]);
    $item2 = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'material_id' => $mat2->id, 'position' => 2]);

    // 1. Unlocked item 1 serves presigned URL and saves page progress
    $this->actingAs($student)
        ->getJson(route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $item1]))
        ->assertOk()
        ->assertJson([
            'item_id' => $item1->id,
            'url' => 'https://silo.local/signed/test.pdf',
        ]);

    // A link goes straight to the file: phones cannot show a PDF inside the page
    $link = route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $item1]);
    $this->get(route('study-plans.show', $plan))->assertOk()->assertSee('href="'.$link.'"', false);
    $this->get($link)->assertRedirect('https://silo.local/signed/test.pdf');
    $this->get(route('study-plans.items.pdf-url', ['studyPlan' => $plan, 'item' => $item2]))->assertForbidden();

    // A page typed wrong can be corrected: the last number saved is the one that counts
    foreach ([140, 14] as $page) {
        $this->actingAs($student)
            ->postJson(route('study-plans.items.page', ['studyPlan' => $plan, 'item' => $item1]), ['page' => $page])
            ->assertOk()
            ->assertJson(['last_page_viewed' => $page]);
    }

    // 2. Completing item 1 marks it completed, unlocks item 2, updates progress to 50% and dispatches StudyFileCompleted
    $this->actingAs($student)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item1]), ['page' => 20])
        ->assertOk()
        ->assertJson([
            'item_id' => $item1->id,
            'status' => StudyItemStatus::Completed->value,
            'completion_percentage' => 50,
            'next_unlocked_item_id' => $item2->id,
            'plan_completed' => false,
            'newly_completed' => true,
        ]);

    Event::assertDispatchedTimes(StudyFileCompleted::class, 1);

    // 3. Re-completing item 1 is idempotent and does NOT re-dispatch StudyFileCompleted
    $this->actingAs($student)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item1]))
        ->assertOk()
        ->assertJson(['newly_completed' => false]);

    Event::assertDispatchedTimes(StudyFileCompleted::class, 1);

    // 4. Item 2 is now unlocked and completing it finishes the entire plan (100%)
    $this->actingAs($student)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item2]))
        ->assertOk()
        ->assertJson([
            'completion_percentage' => 100,
            'next_unlocked_item_id' => null,
            'plan_completed' => true,
            'newly_completed' => true,
        ]);

    Event::assertDispatchedTimes(StudyFileCompleted::class, 2);

    $progress = StudyPlanProgress::query()
        ->where('study_plan_id', $plan->id)
        ->where('user_id', $student->id)
        ->firstOrFail();

    expect($progress->completion_percentage)->toBe(100.0)
        ->and($progress->completed_at)->not->toBeNull();

    $state1 = StudyPlanItemState::query()
        ->where('study_plan_progress_id', $progress->id)
        ->where('study_plan_item_id', $item1->id)
        ->firstOrFail();

    expect($state1->last_page_viewed)->toBe(20);
});

test('the last file of a plan does not promise a next one', function (): void {
    $plan = StudyPlan::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $plan->course_id]);
    [$first, $last] = StudyPlanItem::factory()->count(2)->sequence(['position' => 1], ['position' => 2])->create(['study_plan_id' => $plan->id])->all();

    $this->actingAs($student)->get(route('study-plans.show', $plan))
        ->assertSee('Segna file come completato e sblocca il prossimo');
    $this->post(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $first]))
        ->assertSessionHas('success', 'File completato! Passaggio successivo sbloccato.');

    $this->get(route('study-plans.show', ['studyPlan' => $plan, 'item' => $last]))
        ->assertSee('Segna file come completato')
        ->assertDontSee('e sblocca il prossimo');
    $this->post(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $last]))
        ->assertSessionHas('success', 'File completato! Hai finito il piano di studio.');
});

test('cross-plan item access returns 404', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $planA = StudyPlan::factory()->create(['course_id' => $course->id]);
    $planB = StudyPlan::factory()->create(['course_id' => $course->id]);
    $itemFromB = StudyPlanItem::factory()->create(['study_plan_id' => $planB->id, 'position' => 1]);

    $this->actingAs($student)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $planA, 'item' => $itemFromB]))
        ->assertNotFound();
});

test('study plan player renders reactive savedPage counter and rejects non-numeric slugs with 404', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);

    $this->actingAs($student)
        ->get(route('study-plans.show', $plan))
        ->assertOk()
        ->assertSee('x-text="savedPage"', false);

    $this->actingAs($student)
        ->get('/plans/non-esistente')
        ->assertNotFound();
});

test('saving or completing a page beyond the PDF page count returns 422', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $file = StoredFile::factory()->create(['page_count' => 15]);
    $material = Material::factory()->create(['course_id' => $course->id, 'stored_file_id' => $file->id]);
    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    $item = StudyPlanItem::factory()->create([
        'study_plan_id' => $plan->id,
        'material_id' => $material->id,
        'position' => 1,
    ]);

    $this->actingAs($student)
        ->postJson(route('study-plans.items.page', ['studyPlan' => $plan, 'item' => $item]), ['page' => 16])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['page']);

    $this->actingAs($student)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item]), ['page' => 20])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['page']);

    $this->actingAs($student)
        ->postJson(route('study-plans.items.page', ['studyPlan' => $plan, 'item' => $item]), ['page' => 15])
        ->assertOk()
        ->assertJson(['last_page_viewed' => 15]);
});

test('player enforces max page attribute and locks quiz UI until the PDF is completed', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $file = StoredFile::factory()->create(['page_count' => 12]);
    $material = Material::factory()->create(['course_id' => $course->id, 'stored_file_id' => $file->id]);
    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    $item = StudyPlanItem::factory()->create([
        'study_plan_id' => $plan->id,
        'material_id' => $material->id,
        'position' => 1,
    ]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item->id]);
    Question::factory()->withOptions(['A', 'B'], 'A')->create(['quiz_id' => $quiz->id, 'position' => 1]);

    $this->actingAs($student)
        ->get(route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]))
        ->assertOk()
        ->assertSee('max="12"', false)
        ->assertSee('Completa prima il PDF')
        ->assertDontSee('Invia risposte quiz');

    $this->actingAs($student)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item]), ['page' => 12])
        ->assertOk();

    $this->actingAs($student)
        ->get(route('study-plans.show', ['studyPlan' => $plan, 'item' => $item->id]))
        ->assertOk()
        ->assertSee('Invia risposte quiz')
        ->assertDontSee('Completa prima il PDF');
});

test('uploading a PDF via FileStorageContract extracts and stores page_count', function (): void {
    Storage::fake('s3');
    $student = User::factory()->create();

    $tmpFile = tempnam(sys_get_temp_dir(), 'recapp_pdf_upload_');
    expect($tmpFile)->not->toBeFalse();
    file_put_contents((string) $tmpFile, "%PDF-1.4\n1 0 obj << /Type /Pages /Count 9 >> endobj\n%%EOF");

    try {
        $uploaded = new UploadedFile((string) $tmpFile, 'dispensa.pdf', 'application/pdf', null, true);
        $dto = app(FileStorageContract::class)->store($uploaded, $student->id, 'materials');
        $storedFile = StoredFile::createFromDto($dto, $student->id);

        expect($dto->pageCount)->toBe(9)
            ->and($storedFile->page_count)->toBe(9);
    } finally {
        @unlink((string) $tmpFile);
    }
});

test('a completed file leads to the next one, and the end of the plan says what to do next', function (): void {
    $plan = StudyPlan::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $plan->course_id]);
    [$first, $last] = StudyPlanItem::factory()->count(2)->sequence(['position' => 1, 'title' => 'Primo'], ['position' => 2, 'title' => 'Secondo'])
        ->create(['study_plan_id' => $plan->id])->all();
    $page = static fn (StudyPlanItem $item): string => route('study-plans.show', ['studyPlan' => $plan, 'item' => $item]);
    $complete = fn (StudyPlanItem $item) => $this->post(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item]));

    $this->actingAs($student)->get($page($first))->assertDontSee('Vai al prossimo file');
    $complete($first)->assertRedirect($page($last));
    $this->get($page($first))->assertSeeInOrder(['Vai al prossimo file', 'Secondo']);

    $complete($last)->assertRedirect($page($last));
    $this->get($page($last))->assertSee('E adesso?')->assertSee('Altri piani')->assertDontSee('Vai al prossimo file');
    $this->get($page($last))->assertDontSee('E adesso?')
        ->assertSee(route('gamification.leaderboard.study-plan', $plan));
});
