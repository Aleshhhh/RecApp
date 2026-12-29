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
            'file' => makeMaterialUploadFile("doc_{$i}.pdf", "%PDF-1.4\n%{$i}\n%%EOF", 'application/pdf'),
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

test('a course holds each file once: the second time the answer is the material already there', function (): void {
    Storage::fake('s3');

    $course = Course::factory()->create();
    [$anna, $bruno] = User::factory()->count(2)->create();
    foreach ([$anna, $bruno] as $student) {
        CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    }

    $send = fn (User $student, Course $to, string $title) => $this->actingAs($student)->postJson(route('materials.store'), [
        'course_id' => $to->id,
        'title' => $title,
        'type' => MaterialType::Notes->value,
        'academic_year' => '2026/2027',
        'file' => makeMaterialUploadFile("{$title}.pdf", "%PDF-1.4\n% the same pages\n%%EOF", 'application/pdf'),
    ]);

    $first = $send($anna, $course, 'Appunti di Reti')->assertCreated()->assertJsonPath('format', 'pdf');

    Event::fake([MaterialUploaded::class]);
    $send($bruno, $course, 'Altro titolo')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => "«Appunti di Reti», caricato da {$anna->name}"])
        ->assertJsonPath('errors.duplicate_of.0', (string) $first->json('id'));

    expect(Material::query()->count())->toBe(1)
        ->and(StoredFile::query()->count())->toBe(1)
        ->and(Storage::disk('s3')->allFiles('materials'))->toHaveCount(1);
    Event::assertNotDispatched(MaterialUploaded::class); // No points for a copy.

    // The same notes can be useful in another course.
    $other = Course::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $bruno->id, 'course_id' => $other->id]);
    $send($bruno, $other, 'Appunti di Reti')->assertCreated();

    // Once deleted the file can come back.
    $this->actingAs($anna)->deleteJson(route('materials.destroy', (int) $first->json('id')))->assertOk();
    $send($bruno, $course, 'Appunti ricaricati')->assertCreated();
});

test('the materials page says which material is already there and leads to it', function (): void {
    Storage::fake('s3');

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $data = static fn (): array => [
        'course_id' => $course->id,
        'title' => 'Dispensa',
        'type' => MaterialType::Handouts->value,
        'academic_year' => '2026/2027',
        'file' => makeMaterialUploadFile('dispensa.pdf', "%PDF-1.4\n%%EOF", 'application/pdf'),
    ];

    $this->actingAs($student)->post(route('materials.store'), $data());
    $material = Material::query()->sole();

    $this->from(route('materials.index'))
        ->followingRedirects()
        ->post(route('materials.store'), $data())
        ->assertOk()
        ->assertSee('Questo file è già tra i materiali')
        ->assertSee('Apri il materiale già presente')
        ->assertDontSee('<li>'.$material->id.'</li>', false)
        ->assertSee('href="'.route('materials.reviews.index', $material).'"', false);
});

test('a material uploaded from the study plans is the same, and leads back there', function (): void {
    Storage::fake('s3');

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $data = static fn (string $from, string $bytes): array => [
        'from' => $from,
        'course_id' => $course->id,
        'title' => 'Capitolo 1',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2026/2027',
        'file' => makeMaterialUploadFile('capitolo.pdf', "%PDF-1.4\n%{$bytes}\n%%EOF", 'application/pdf'),
    ];

    $this->actingAs($student)
        ->get(route('study-plans.index'))
        ->assertOk()
        ->assertSee('method="POST" action="'.route('materials.store').'"', false)
        ->assertSee('name="from" value="study-plans"', false);

    $this->post(route('materials.store'), $data('study-plans', 'a'))
        ->assertRedirect(route('study-plans.index'))
        ->assertSessionHas('success', 'Materiale didattico caricato con successo!');

    expect(Material::query()->sole())
        ->course_id->toBe($course->id)
        ->author_id->toBe($student->id);

    // Only the pages we know: an address sent by the browser is never followed.
    $this->post(route('materials.store'), $data('https://altrove.example', 'b'))->assertSessionHasErrors('from');
    expect(Material::query()->count())->toBe(1);
});

test('who has no course that accepts files does not see the upload among the study plans', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('study-plans.index'))
        ->assertOk()
        ->assertDontSee('method="POST" action="'.route('materials.store').'"', false);
});

test('in the plan editor the upload form keeps clear of the errors and the texts of the plan', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $html = (string) $this->actingAs($student)
        ->from(route('study-plans.create'))
        ->followingRedirects()
        ->post(route('study-plans.store'), ['course_id' => $course->id, 'title' => str_repeat('Titolo ', 40), 'description' => 'Descrizione del piano'])
        ->assertOk()
        ->getContent();

    $upload = str($html)->after('method="POST" action="'.route('materials.store').'"')->before('</form>')->toString();
    expect($html)->toContain('role="alert"')->toContain('Descrizione del piano')
        ->and($upload)->toContain('name="file"')->toContain('accept=".pdf"')
        ->not->toContain('Descrizione del piano')->not->toContain('Titolo Titolo')->not->toContain('aria-invalid="true"');
});
