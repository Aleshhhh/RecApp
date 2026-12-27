<?php

declare(strict_types=1);

use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Materials\CourseCatalogService;
use App\Services\Materials\EnrollmentService;
use Database\Seeders\DegreeProgramCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('degree program catalog seeder is idempotent and seeds both Ingegneria Informatica curricula without Prova Finale', function (): void {
    $this->seed(DegreeProgramCatalogSeeder::class);
    $this->seed(DegreeProgramCatalogSeeder::class);

    expect(DegreeProgram::query()->count())->toBe(2)
        ->and(Course::query()->count())->toBe(24)
        ->and(Course::query()->where('code', '2024')->exists())->toBeFalse();

    $automazione = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_AUTOMAZIONE_CODE)
        ->firstOrFail();

    $sistemi = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_SISTEMI_CODE)
        ->firstOrFail();

    $automazioneCodes = Course::query()
        ->active()
        ->forDegreeProgram($automazione->id)
        ->pluck('code')
        ->all();

    $sistemiCodes = Course::query()
        ->active()
        ->forDegreeProgram($sistemi->id)
        ->pluck('code')
        ->all();

    expect($automazioneCodes)->toHaveCount(21)
        ->toContain('2124', '2633', '2129', '4000MATBA', '2185', '2329')
        ->not->toContain('2887', '2183', '2176');

    expect($sistemiCodes)->toHaveCount(21)
        ->toContain('2887', '2183', '2176', '4000MATBA', '2185', '2329')
        ->not->toContain('2124', '2633', '2129');

    $sharedCodes = array_values(array_intersect($automazioneCodes, $sistemiCodes));
    expect($sharedCodes)->toHaveCount(18);
});

test('students in Automazione and Sistemi curricula enroll in their 21 courses and share the same 18 core Course records', function (): void {
    $this->seed(DegreeProgramCatalogSeeder::class);

    $automazione = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_AUTOMAZIONE_CODE)
        ->firstOrFail();

    $sistemi = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_SISTEMI_CODE)
        ->firstOrFail();

    $enrollmentService = app(EnrollmentService::class);

    $autStudent = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $autStudent->id,
        'degree_program_id' => $automazione->id,
    ]);

    $saiStudent = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $saiStudent->id,
        'degree_program_id' => $sistemi->id,
    ]);

    expect($enrollmentService->enrollInDegreeProgramCourses($autStudent, $automazione))->toBe(21)
        ->and($enrollmentService->enrollInDegreeProgramCourses($saiStudent, $sistemi))->toBe(21);

    $autCourseIds = $enrollmentService->enrolledCourseIds($autStudent->id);
    $saiCourseIds = $enrollmentService->enrolledCourseIds($saiStudent->id);

    expect($autCourseIds)->toHaveCount(21)
        ->and($saiCourseIds)->toHaveCount(21)
        ->and(array_intersect($autCourseIds, $saiCourseIds))->toHaveCount(18);

    expect(CourseEnrollment::query()->where('user_id', $autStudent->id)->where('is_elective', true)->count())->toBe(0)
        ->and(CourseEnrollment::query()->where('user_id', $saiStudent->id)->where('is_elective', true)->count())->toBe(0);
});

test('shared courses are non-elective for Sistemi students while Automazione-only courses are electives', function (): void {
    $this->seed(DegreeProgramCatalogSeeder::class);

    $sistemi = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_SISTEMI_CODE)
        ->firstOrFail();

    $saiStudent = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $saiStudent->id,
        'degree_program_id' => $sistemi->id,
    ]);

    $sharedCourse = Course::query()->where('code', '4000MATBA')->firstOrFail();
    $autOnlyCourse = Course::query()->where('code', '2124')->firstOrFail();

    $enrollmentService = app(EnrollmentService::class);

    $sharedEnrollment = $enrollmentService->enroll($saiStudent, $sharedCourse);
    $electiveEnrollment = $enrollmentService->enroll($saiStudent, $autOnlyCourse);

    expect($sharedCourse->belongsToDegreeProgram($sistemi->id))->toBeTrue()
        ->and($autOnlyCourse->belongsToDegreeProgram($sistemi->id))->toBeFalse()
        ->and($sharedEnrollment->is_elective)->toBeFalse()
        ->and($electiveEnrollment->is_elective)->toBeTrue();
});

test('catalog filters return 21 courses per curriculum and render the student curriculum label on shared courses', function (): void {
    $this->seed(DegreeProgramCatalogSeeder::class);

    $automazione = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_AUTOMAZIONE_CODE)
        ->firstOrFail();

    $sistemi = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_SISTEMI_CODE)
        ->firstOrFail();

    $saiStudent = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $saiStudent->id,
        'degree_program_id' => $sistemi->id,
    ]);

    app(EnrollmentService::class)->enrollInDegreeProgramCourses($saiStudent, $sistemi);

    $catalogService = app(CourseCatalogService::class);

    $autCatalog = $catalogService->catalogForUser($saiStudent, degreeProgramId: $automazione->id, scope: 'all');
    $saiCatalog = $catalogService->catalogForUser($saiStudent, degreeProgramId: $sistemi->id, scope: 'all');

    expect($autCatalog['courses'])->toHaveCount(21)
        ->and($saiCatalog['courses'])->toHaveCount(21);

    $sharedCourse = Course::query()->where('code', '4000MATBA')->firstOrFail();

    $this->actingAs($saiStudent)
        ->get(route('materials.subject', $sharedCourse))
        ->assertOk()
        ->assertSee('Analisi Matematica')
        ->assertSee('Ingegneria Informatica: Sistemi e Applicazioni Informatiche')
        ->assertDontSee('Ingegneria Informatica: Automazione');
});

test('registering as 3rd-year Sistemi student enrolls only in 6 3rd-year courses plus selected shared previous-year courses', function (): void {
    $this->seed(DegreeProgramCatalogSeeder::class);

    $sistemi = DegreeProgram::query()
        ->where('code', DegreeProgramCatalogSeeder::PROGRAM_SISTEMI_CODE)
        ->firstOrFail();

    $analisi = Course::query()->where('code', '4000MATBA')->firstOrFail();
    $sistemiOperativi = Course::query()->where('code', '2174')->firstOrFail();

    Mail::fake();

    $this->post(route('identity.register.submit'), [
        'first' => 'Marco',
        'last' => 'Rinaldi',
        'username' => 'm.rinaldi3',
        'email' => 'm.rinaldi3@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $sistemi->id,
        'year_of_study' => 3,
        'previous_course_ids' => [$analisi->id, $sistemiOperativi->id],
        'enrollment_year' => 2024,
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $this->get($verificationUrl)->assertRedirect(route('dashboard'));

    $student = User::query()->where('email', 'm.rinaldi3@studenti.poliba.it')->firstOrFail();
    $enrolledCodes = Course::query()
        ->whereIn('id', CourseEnrollment::query()->where('user_id', $student->id)->pluck('course_id'))
        ->pluck('code')
        ->all();

    expect($enrolledCodes)->toHaveCount(8)
        ->toContain('2329', '2172', '2456', '2183', '2887', '2176', '4000MATBA', '2174')
        ->not->toContain('2124', '2633', '2129', '4000CHIBA', '2010');
});
