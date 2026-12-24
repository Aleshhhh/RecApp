<?php

declare(strict_types=1);

use App\Enums\MaterialType;
use App\Events\MaterialUploaded;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\StoredFile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Admin\SystemParameterService;
use App\Services\Materials\MaterialService;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeMaterialUploadFile(string $clientName, string $bytes, string $mime): UploadedFile
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'recapp_mat_');
    expect($tmpPath)->not->toBeFalse();
    file_put_contents((string) $tmpPath, $bytes);

    return new UploadedFile((string) $tmpPath, $clientName, $mime, null, true);
}

test('enrolled student uploads valid PDF material transactionally and dispatches MaterialUploaded', function (): void {
    Storage::fake('s3');
    Event::fake([MaterialUploaded::class]);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $pdf = makeMaterialUploadFile('lezione_1.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF", 'application/pdf');

    $response = $this->actingAs($student)->postJson(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'Appunti Lezione 1',
        'description' => 'Introduzione agli algoritmi.',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2026',
        'file' => $pdf,
    ])->assertCreated();

    $material = Material::query()->with('storedFile')->findOrFail((int) $response->json('id'));

    expect($material->storedFile)->not->toBeNull()
        ->and($material->storedFile?->sha256_hash)->toHaveLength(64)
        ->and(Storage::disk('s3')->exists($material->storedFile->storage_path ?? ''))->toBeTrue();

    Event::assertDispatched(MaterialUploaded::class, static fn (MaterialUploaded $e): bool => $e->materialId === $material->id && $e->uploaderId === $student->id && $e->courseId === $course->id);
});

test('real upload triggers both Admin SystemEventLog and Gamification points and badge', function (): void {
    Storage::fake('s3');
    $this->seed(SystemParameterSeeder::class);
    $this->seed(BadgeSeeder::class);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $pdf = makeMaterialUploadFile('dispensa.pdf', "%PDF-1.4\n%%EOF", 'application/pdf');

    $this->actingAs($student)->post(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'Dispensa Completa',
        'type' => MaterialType::Handouts->value,
        'academic_year' => '2025/2026',
        'file' => $pdf,
    ])
        ->assertRedirect(route('materials.subject', ['course' => $course, 'tab' => 'materials']))
        ->assertSessionHas('badge_unlocked');

    expect(SystemEventLog::query()->where('event_type', 'materials.uploaded')->exists())->toBeTrue()
        ->and($student->refresh()->total_points)->toBe(40); // +20 upload + 20 Primo Contributo
});

test('unenrolled student gets 403 and invalid spoofed file or academic year returns 422 with zero S3 orphans', function (): void {
    Storage::fake('s3');

    $course = Course::factory()->create();
    $outsider = User::factory()->create();
    $enrolled = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $enrolled->id, 'course_id' => $course->id]);

    $validPdf = makeMaterialUploadFile('ok.pdf', "%PDF-1.4\n%%EOF", 'application/pdf');

    $this->actingAs($outsider)->postJson(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'Tentativo non iscritto',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2026',
        'file' => $validPdf,
    ])->assertForbidden();

    $spoofedPdf = makeMaterialUploadFile('fake.pdf', 'NOT_A_REAL_PDF', 'application/pdf');

    $this->actingAs($enrolled)->postJson(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'File spoofato',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2026',
        'file' => $spoofedPdf,
    ])->assertUnprocessable()->assertJsonValidationErrors('file');

    $this->actingAs($enrolled)->postJson(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'Anno invalido',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2028',
        'file' => makeMaterialUploadFile('ok2.pdf', "%PDF-1.4\n%%EOF", 'application/pdf'),
    ])->assertUnprocessable()->assertJsonValidationErrors('academic_year');

    expect(Material::query()->count())->toBe(0)
        ->and(StoredFile::query()->count())->toBe(0)
        ->and(Storage::disk('s3')->allFiles('materials'))->toBe([]);
});

test('rolls back orphan S3 object if database insert fails during material upload', function (): void {
    Storage::fake('s3');

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    Material::creating(static function (): void {
        throw new RuntimeException('Errore DB simulato');
    });

    $service = app(MaterialService::class);
    $pdf = makeMaterialUploadFile('rollback.pdf', "%PDF-1.4\n%%EOF", 'application/pdf');

    try {
        expect(static fn () => $service->upload(
            uploader: $student,
            course: $course,
            attributes: [
                'title' => 'Test Rollback',
                'type' => MaterialType::Notes->value,
                'academic_year' => '2025/2026',
            ],
            file: $pdf,
        ))->toThrow(RuntimeException::class);
    } finally {
        Material::flushEventListeners();
    }

    expect(StoredFile::query()->count())->toBe(0)
        ->and(Storage::disk('s3')->allFiles('materials'))->toBe([]);
});

test('upload endpoint enforces rate limiting returning 429 after 10 uploads in one minute', function (): void {
    Storage::fake('s3');
    Event::fake([MaterialUploaded::class]);
    $this->seed(SystemParameterSeeder::class);

    $admin = User::factory()->admin()->create();
    app(SystemParameterService::class)->set('upload.daily_quota_per_student', 20, $admin->id);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    for ($i = 1; $i <= 10; $i++) {
        $this->actingAs($student)->postJson(route('materials.store'), [
            'course_id' => $course->id,
            'title' => sprintf('Materiale #%d', $i),
            'type' => MaterialType::Notes->value,
            'academic_year' => '2025/2026',
            'file' => makeMaterialUploadFile("doc_{$i}.pdf", "%PDF-1.4\n%%EOF", 'application/pdf'),
        ])->assertCreated();
    }

    $this->actingAs($student)->postJson(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'Materiale #11 throttled',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2026',
        'file' => makeMaterialUploadFile('doc_11.pdf', "%PDF-1.4\n%%EOF", 'application/pdf'),
    ])->assertTooManyRequests();
});

test('protects materials referenced in study plans and allows author/admin deletion of unused materials', function (): void {
    Storage::fake('s3');

    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $response = $this->actingAs($author)->postJson(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'Materiale Eliminabile',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2026',
        'file' => makeMaterialUploadFile('del.pdf', "%PDF-1.4\n%%EOF", 'application/pdf'),
    ])->assertCreated();

    $material = Material::query()->with('storedFile')->findOrFail((int) $response->json('id'));
    $storagePath = $material->storedFile->storage_path ?? '';

    // Peer cannot delete
    $this->actingAs($peer)->deleteJson(route('materials.destroy', $material))->assertForbidden();

    // Referenced material cannot be deleted
    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'material_id' => $material->id]);

    $this->actingAs($author)->deleteJson(route('materials.destroy', $material))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('material');

    // Once unreferenced, author deletes DB rows and S3 object
    $plan->delete();
    $this->actingAs($author)->deleteJson(route('materials.destroy', $material))
        ->assertOk()
        ->assertJsonPath('deleted', true);

    expect(Material::query()->find($material->id))->toBeNull()
        ->and(StoredFile::query()->where('storage_path', $storagePath)->exists())->toBeFalse()
        ->and(Storage::disk('s3')->exists($storagePath))->toBeFalse();
});
