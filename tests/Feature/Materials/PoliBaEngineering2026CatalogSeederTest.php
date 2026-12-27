<?php

declare(strict_types=1);

use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\User;
use App\Services\Identity\RegistrationService;
use Database\Seeders\DegreeProgramCatalogSeeder;
use Database\Seeders\PoliBaEngineering2026CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('poliba engineering 2026 seeder is idempotent, preserves 2024 curricula, and seeds all 26 new engineering curricula', function (): void {
    $this->seed(DegreeProgramCatalogSeeder::class);
    $this->seed(PoliBaEngineering2026CatalogSeeder::class);
    $this->seed(PoliBaEngineering2026CatalogSeeder::class);

    // 2 legacy 2024 curricula + 26 new 2026/2027 engineering curricula
    expect(DegreeProgram::query()->count())->toBe(28);

    // Existing 2024 curricula remain intact with 21 courses each
    $aut2024 = DegreeProgram::query()->where('code', DegreeProgramCatalogSeeder::PROGRAM_AUTOMAZIONE_CODE)->firstOrFail();
    $sai2024 = DegreeProgram::query()->where('code', DegreeProgramCatalogSeeder::PROGRAM_SISTEMI_CODE)->firstOrFail();

    expect(Course::query()->active()->forDegreeProgram($aut2024->id)->count())->toBe(21)
        ->and(Course::query()->active()->forDegreeProgram($sai2024->id)->count())->toBe(21);

    // Shared 2024 course metadata is preserved
    $analisi = Course::query()->where('code', '4000MATBA')->firstOrFail();
    expect($analisi->name)->toBe('Analisi Matematica')
        ->and($analisi->degree_program_id)->toBe($aut2024->id);

    // Architecture and Design are excluded
    expect(DegreeProgram::query()->whereIn('code', ['LT52', 'LT50-R'])->exists())->toBeFalse();

    // Non-exam items (Prova Finale, OFA, Tirocinio) are excluded
    expect(Course::query()->whereIn('code', ['2024', '3979', '2748', '3599'])->exists())->toBeFalse();

    // Newly imported 2026/2027 LT17-R P-TECH curriculum is present
    $ptech = DegreeProgram::query()->where('code', 'LT17-R-PTECH')->firstOrFail();
    expect(Course::query()->active()->forDegreeProgram($ptech->id)->count())->toBe(21);
});

test('per-program study years enroll students in the exact right year for shared PoliBa courses', function (): void {
    $this->seed(DegreeProgramCatalogSeeder::class);
    $this->seed(PoliBaEngineering2026CatalogSeeder::class);

    $elettronica = DegreeProgram::query()->where('code', 'LT18-R-ELE')->firstOrFail();
    $informatica2026 = DegreeProgram::query()->where('code', 'LT17-R-AUT')->firstOrFail();
    $gestionaleInf = DegreeProgram::query()->where('code', 'LT03-R-INF')->firstOrFail();

    // Calcolo Numerico (2171): Year 1 in LT18-R-ELE, Year 2 in LT17-R-AUT
    $eleYear1Codes = Course::query()->active()->forDegreeProgramYear($elettronica->id, 1)->pluck('code')->all();
    $infYear1Codes = Course::query()->active()->forDegreeProgramYear($informatica2026->id, 1)->pluck('code')->all();
    $infYear2Codes = Course::query()->active()->forDegreeProgramYear($informatica2026->id, 2)->pluck('code')->all();

    expect($eleYear1Codes)->toContain('2171')
        ->and($infYear1Codes)->not->toContain('2171')
        ->toContain('2281')
        ->and($infYear2Codes)->toContain('2171');

    // Sistemi Operativi (2174): Year 3 in LT03-R-INF, Year 2 in LT17-R-AUT
    $gesYear3Codes = Course::query()->active()->forDegreeProgramYear($gestionaleInf->id, 3)->pluck('code')->all();
    expect($gesYear3Codes)->toContain('2174')
        ->and($infYear2Codes)->toContain('2174');

    // RegistrationService groups courses using per-program years
    $registrationService = app(RegistrationService::class);
    $grouped = $registrationService->coursesByDegreeProgram(DegreeProgram::query()->whereIn('id', [$elettronica->id, $informatica2026->id])->get());

    $eleCalcolo = collect($grouped[$elettronica->id])->firstWhere('code', '2171');
    $infCalcolo = collect($grouped[$informatica2026->id])->firstWhere('code', '2171');

    expect($eleCalcolo['year_of_study'] ?? null)->toBe(1)
        ->and($infCalcolo['year_of_study'] ?? null)->toBe(2);

    // HTTP registration as 1st-year LT18-R-ELE student enrolls in 2171 automatically
    Mail::fake();

    $this->post(route('identity.register.submit'), [
        'first' => 'Paolo',
        'last' => 'Greco',
        'username' => 'p.greco.ele',
        'email' => 'p.greco.ele@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $elettronica->id,
        'year_of_study' => 1,
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $this->get($verificationUrl)->assertRedirect(route('dashboard'));

    $student = User::query()->where('email', 'p.greco.ele@studenti.poliba.it')->firstOrFail();
    $enrolledCodes = Course::query()
        ->whereIn('id', CourseEnrollment::query()->where('user_id', $student->id)->pluck('course_id'))
        ->pluck('code')
        ->all();

    expect($enrolledCodes)->toHaveCount(8)
        ->toContain('2171', '2157', '4000MATBA')
        ->not->toContain('2159', '2164');
});
