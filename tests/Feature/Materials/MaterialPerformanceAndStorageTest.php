<?php

declare(strict_types=1);

use App\Enums\FileFormat;
use App\Enums\MaterialType;
use App\Events\MaterialUploaded;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\Thread;
use App\Models\User;
use App\Services\Admin\SystemParameterService;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makeQuotaTestPdf(string $name): UploadedFile
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'recapp_f3b1_');
    expect($tmpPath)->not->toBeFalse();
    file_put_contents((string) $tmpPath, "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");

    return new UploadedFile((string) $tmpPath, $name, 'application/pdf', null, true);
}

test('combined material search meets RNF-1.1 (< 2s) across 500 seeded materials with zero lazy loading', function (): void {
    $courses = Course::factory()->count(5)->create();
    $authors = User::factory()->count(20)->create();
    $viewer = User::factory()->create();

    foreach ($courses as $course) {
        CourseEnrollment::factory()->create(['user_id' => $viewer->id, 'course_id' => $course->id]);
    }

    $now = now();
    $storedFileRows = [];
    $materialTypes = MaterialType::cases();
    $academicYears = ['2023/2024', '2024/2025', '2025/2026'];

    for ($i = 0; $i < 500; $i++) {
        $uuid = (string) Str::uuid();
        $storedFileRows[] = [
            'uuid' => $uuid,
            'uploader_id' => $authors[$i % 20]->id,
            'disk' => 's3',
            'storage_path' => sprintf('materials/%s.pdf', $uuid),
            'original_name' => sprintf('dispensa_%d.pdf', $i),
            'mime_type' => 'application/pdf',
            'format' => FileFormat::Pdf->value,
            'size_bytes' => 102400 + $i,
            'created_at' => $now->copy()->subDays($i % 60),
            'updated_at' => $now->copy()->subDays($i % 60),
        ];
    }

    StoredFile::query()->insert($storedFileRows);
    $storedFileIds = StoredFile::query()->orderBy('id')->pluck('id')->all();

    $materialRows = [];
    for ($i = 0; $i < 500; $i++) {
        $createdAt = $now->copy()->subDays($i % 60);
        $materialRows[] = [
            'course_id' => $courses[$i % 5]->id,
            'author_id' => $authors[$i % 20]->id,
            'stored_file_id' => $storedFileIds[$i],
            'title' => sprintf('Dispensa Benchmark %d %s', $i, $i % 3 === 0 ? 'Fourier' : 'Algebra'),
            'description' => 'Contenuto di test prestazionale per la ricerca combinata.',
            'type' => $materialTypes[$i % count($materialTypes)]->value,
            'academic_year' => $academicYears[$i % count($academicYears)],
            'download_count' => $i * 2,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    Material::query()->insert($materialRows);

    $queryParams = [
        'course' => $courses[0]->id,
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2026',
        'q' => 'Fourier',
        'date_from' => $now->copy()->subDays(45)->toDateString(),
        'date_to' => $now->toDateString(),
        'sort' => 'downloads',
    ];

    $start = microtime(true);
    $this->actingAs($viewer)->getJson(route('materials.index', $queryParams))->assertOk();
    $jsonElapsed = microtime(true) - $start;

    $start = microtime(true);
    $this->actingAs($viewer)->get(route('materials.index', $queryParams))->assertOk();
    $htmlElapsed = microtime(true) - $start;

    expect($jsonElapsed)->toBeLessThan(2.0)
        ->and($htmlElapsed)->toBeLessThan(2.0);
});

test('orphan cleanup command preserves active and in-grace files, supports dry-run, and purges old DB and S3 orphans', function (): void {
    Storage::fake('s3');
    $disk = Storage::disk('s3');

    $course = Course::factory()->create();
    $user = User::factory()->create();

    // Active files referenced by Material, Thread, and Reply
    $materialFile = StoredFile::factory()->create(['storage_path' => 'materials/active-mat.pdf', 'created_at' => now()->subHours(5)]);
    $threadFile = StoredFile::factory()->create(['storage_path' => 'community/active-thread.pdf', 'created_at' => now()->subHours(5)]);
    $replyFile = StoredFile::factory()->create(['storage_path' => 'community/active-reply.pdf', 'created_at' => now()->subHours(5)]);
    $disk->put('materials/active-mat.pdf', 'mat');
    $disk->put('community/active-thread.pdf', 'thread');
    $disk->put('community/active-reply.pdf', 'reply');

    Material::factory()->create(['course_id' => $course->id, 'stored_file_id' => $materialFile->id]);
    $thread = Thread::factory()->create(['course_id' => $course->id, 'author_id' => $user->id, 'stored_file_id' => $threadFile->id]);
    Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $user->id, 'stored_file_id' => $replyFile->id]);

    // Recent unreferenced DB file (inside grace window -> must survive)
    $freshOrphan = StoredFile::factory()->create(['storage_path' => 'materials/fresh-orphan.pdf', 'created_at' => now()->subMinutes(10)]);
    $disk->put('materials/fresh-orphan.pdf', 'fresh');

    // Old unreferenced DB file + S3 object (outside grace window -> must be deleted)
    $oldDbOrphan = StoredFile::factory()->create(['storage_path' => 'materials/old-db-orphan.pdf', 'created_at' => now()->subHours(3)]);
    $disk->put('materials/old-db-orphan.pdf', 'old-db');

    // Old S3-only orphan object without DB row (outside grace window -> must be deleted)
    $disk->put('community/old-s3-only.pdf', 'old-s3');
    touch($disk->path('community/old-s3-only.pdf'), now()->subHours(3)->getTimestamp());

    // Dry-run finds both orphans without deleting anything
    $dryExit = Artisan::call('materials:cleanup-orphans', ['--minutes' => 60, '--dry-run' => true]);
    expect($dryExit)->toBe(0)
        ->and(StoredFile::query()->find($oldDbOrphan->id))->not->toBeNull()
        ->and($disk->exists('materials/old-db-orphan.pdf'))->toBeTrue()
        ->and($disk->exists('community/old-s3-only.pdf'))->toBeTrue();

    // Real run deletes old DB + S3 orphans while preserving active and fresh files
    $cleanExit = Artisan::call('materials:cleanup-orphans', ['--minutes' => 60]);
    expect($cleanExit)->toBe(0)
        ->and(StoredFile::query()->find($oldDbOrphan->id))->toBeNull()
        ->and($disk->exists('materials/old-db-orphan.pdf'))->toBeFalse()
        ->and($disk->exists('community/old-s3-only.pdf'))->toBeFalse()
        ->and(StoredFile::query()->find($materialFile->id))->not->toBeNull()
        ->and(StoredFile::query()->find($threadFile->id))->not->toBeNull()
        ->and(StoredFile::query()->find($replyFile->id))->not->toBeNull()
        ->and(StoredFile::query()->find($freshOrphan->id))->not->toBeNull()
        ->and($disk->exists('materials/fresh-orphan.pdf'))->toBeTrue();
});

test('dynamic daily upload quota blocks uploads beyond configured limit with zero orphan files', function (): void {
    Storage::fake('s3');
    Event::fake([MaterialUploaded::class]);
    $this->seed(SystemParameterSeeder::class);

    $admin = User::factory()->admin()->create();
    app(SystemParameterService::class)->set('upload.daily_quota_per_student', 2, $admin->id);

    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    for ($i = 1; $i <= 2; $i++) {
        $this->actingAs($student)->postJson(route('materials.store'), [
            'course_id' => $course->id,
            'title' => sprintf('Quota PDF %d', $i),
            'type' => MaterialType::Notes->value,
            'academic_year' => '2025/2026',
            'file' => makeQuotaTestPdf("quota_{$i}.pdf"),
        ])->assertCreated();
    }

    $this->actingAs($student)->postJson(route('materials.store'), [
        'course_id' => $course->id,
        'title' => 'Quota PDF 3 bloccato',
        'type' => MaterialType::Notes->value,
        'academic_year' => '2025/2026',
        'file' => makeQuotaTestPdf('quota_3.pdf'),
    ])->assertUnprocessable()->assertJsonValidationErrors('file');

    expect(StoredFile::query()->count())->toBe(2)
        ->and(Storage::disk('s3')->allFiles('materials'))->toHaveCount(2);
});
