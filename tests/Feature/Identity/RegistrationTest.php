<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Events\UserLoggedIn;
use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Identity\InstitutionalEmailValidator;
use App\Services\Identity\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('guest can view registration page with active degree programs and institutional email regex pattern', function (): void {
    $activeProgram = DegreeProgram::factory()->create(['name' => 'Ingegneria Informatica', 'is_active' => true]);
    $inactiveProgram = DegreeProgram::factory()->inactive()->create(['name' => 'Corso Archiviato']);

    $response = $this->get(route('identity.register'));

    $response->assertOk()
        ->assertViewIs('identity.register')
        ->assertSee($activeProgram->name)
        ->assertDontSee($inactiveProgram->name)
        ->assertSee('Email universitaria (@studenti.poliba.it)')
        ->assertSee('pattern="^[a-zA-Z0-9._%+\-]+@studenti\.poliba\.it$"', false)
        ->assertDontSee('<?php', false);
});

test('the registration tells the browser what each personal field is, so it can fill them in (WCAG 1.3.5)', function (): void {
    $html = (string) $this->get(route('identity.register'))->assertOk()->getContent();

    // The email is what the student signs in with: password managers save that one, not the public username.
    foreach (['register_first' => 'given-name', 'register_last' => 'family-name', 'register_username' => 'nickname', 'register_email' => 'username'] as $id => $purpose) {
        expect(preg_match('/<input\b[^>]*\bid="'.$id.'"[^>]*>/s', $html, $field))->toBe(1)
            ->and($field[0])->toContain('autocomplete="'.$purpose.'"');
    }
});

test('student registration sends a 30-minute signed JWT email and activates account with auto-enrollment only after clicking link', function (): void {
    Event::fake([UserLoggedIn::class]);
    Mail::fake();

    $ownProgram = DegreeProgram::factory()->create(['name' => 'Ingegneria Informatica', 'duration_years' => 3]);
    $otherProgram = DegreeProgram::factory()->create(['name' => 'Ingegneria Meccanica', 'duration_years' => 3]);

    $year1Course1 = Course::factory()->create(['degree_program_id' => $ownProgram->id, 'year_of_study' => 1, 'is_active' => true]);
    $year1Course2 = Course::factory()->create(['degree_program_id' => $ownProgram->id, 'year_of_study' => 1, 'is_active' => true]);
    $year2Course = Course::factory()->create(['degree_program_id' => $ownProgram->id, 'year_of_study' => 2, 'is_active' => true]);
    $inactiveCourse = Course::factory()->inactive()->create(['degree_program_id' => $ownProgram->id, 'year_of_study' => 1]);
    $externalCourse = Course::factory()->create(['degree_program_id' => $otherProgram->id, 'year_of_study' => 1, 'is_active' => true]);

    $response = $this->post(route('identity.register.submit'), [
        'first' => 'Mario',
        'last' => 'Rossi',
        'username' => 'm.rossi99',
        'email' => 'M.ROSSI@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $ownProgram->id,
        'year_of_study' => 1,
        'enrollment_year' => 2025,
        'matriculation_number' => '751234',
    ]);

    $response->assertRedirect(route('identity.login'))
        ->assertSessionHas('success');

    $this->assertGuest();

    $pendingUser = User::query()->where('email', 'm.rossi@studenti.poliba.it')->firstOrFail();
    expect($pendingUser->email_verified_at)->toBeNull()
        ->and($pendingUser->is_active)->toBeFalse();

    Event::assertNotDispatched(UserLoggedIn::class);

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return $mail->hasTo('m.rossi@studenti.poliba.it')
            && $mail->expiresInMinutes === 30
            && ! str_contains($mail->verificationUrl, 'm.rossi@studenti.poliba.it');
    });

    expect($verificationUrl)->not->toBe('');
    $jwtToken = basename((string) parse_url($verificationUrl, PHP_URL_PATH));
    $jwtPayload = base64_decode(strtr(explode('.', $jwtToken)[1] ?? '', '-_', '+/'), true);
    expect($jwtPayload)->toBeString()
        ->not->toContain('user_id')
        ->not->toContain('"id"')
        ->not->toContain('m.rossi@studenti.poliba.it');

    $this->get($verificationUrl)
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    $user = $pendingUser->fresh();
    expect($user)->not->toBeNull();
    $this->assertAuthenticatedAs($user);

    expect($user->name)->toBe('Mario Rossi')
        ->and($user->username)->toBe('m.rossi99')
        ->and($user->role)->toBe(UserRole::Student)
        ->and($user->is_active)->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();

    $profile = StudentProfile::query()->with('academicYear')->where('user_id', $user->id)->firstOrFail();
    expect($profile->degree_program_id)->toBe($ownProgram->id)
        ->and($profile->enrollment_year)->toBe(2025)
        ->and($profile->academicYear?->year_of_study)->toBe(1)
        ->and($profile->matriculation_number)->toBe('751234');

    $enrolledCourseIds = CourseEnrollment::query()
        ->where('user_id', $user->id)
        ->pluck('course_id')
        ->all();

    expect($enrolledCourseIds)->toHaveCount(2)
        ->toContain($year1Course1->id, $year1Course2->id)
        ->not->toContain($year2Course->id, $inactiveCourse->id, $externalCourse->id);

    expect(AccessLog::query()->where('user_id', $user->id)->where('status', AccessStatus::Allowed->value)->exists())->toBeTrue();
    expect(SystemEventLog::query()->where('actor_user_id', $user->id)->ofType('identity.registered')->exists())->toBeTrue();

    Event::assertDispatched(UserLoggedIn::class, static fn (UserLoggedIn $event): bool => $event->userId === $user->id);
});

test('unverified registration is hard-deleted after 30 minutes when link expires or purge runs', function (): void {
    Mail::fake();

    $program = DegreeProgram::factory()->create(['duration_years' => 3]);

    $this->post(route('identity.register.submit'), [
        'first' => 'Elena',
        'last' => 'Conti',
        'username' => 'e.conti',
        'email' => 'e.conti@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $pendingUser = User::query()->where('email', 'e.conti@studenti.poliba.it')->firstOrFail();
    $pendingUserId = $pendingUser->id;

    // Advance clock past 30 minutes
    $this->travel(31)->minutes();

    $this->get($verificationUrl)
        ->assertRedirect(route('identity.register'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::query()->whereKey($pendingUserId)->exists())->toBeFalse()
        ->and(StudentProfile::query()->where('user_id', $pendingUserId)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->where('user_id', $pendingUserId)->exists())->toBeFalse()
        ->and(SystemEventLog::query()->where('actor_user_id', $pendingUserId)->exists())->toBeFalse();
});

test('scheduled purge command hard-deletes expired unverified accounts while keeping verified ones', function (): void {
    $verified = User::factory()->create(['email_verified_at' => now()->subHour()]);
    $recentUnverified = User::factory()->unverified()->inactive()->create(['created_at' => now()->subMinutes(10)]);
    $expiredUnverified = User::factory()->unverified()->inactive()->create(['created_at' => now()->subMinutes(31)]);

    $this->artisan('identity:purge-unverified')
        ->assertSuccessful();

    expect(User::query()->whereKey($verified->id)->exists())->toBeTrue()
        ->and(User::query()->whereKey($recentUnverified->id)->exists())->toBeTrue()
        ->and(User::query()->whereKey($expiredUnverified->id)->exists())->toBeFalse();
});

test('accounts created before email verification existed survive purge, registration and login', function (): void {
    $legacy = User::factory()->unverified()->create([
        'email' => 'storico@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'created_at' => now()->subMonth(),
    ]);

    $this->artisan('identity:purge-unverified')->assertSuccessful();
    $this->post(route('identity.login.submit'), ['email' => $legacy->email, 'password' => 'sbagliata']);

    expect($legacy->fresh())->not->toBeNull();

    $pending = User::factory()->unverified()->inactive()->create(['created_at' => now()->subMinutes(10)]);
    (require database_path('migrations/2026_12_27_190000_verify_students_registered_before_email_verification.php'))->up();

    expect($legacy->fresh()->email_verified_at)->not->toBeNull()
        ->and($pending->fresh()->email_verified_at)->toBeNull();

    $this->post(route('identity.login.submit'), ['email' => $legacy->email, 'password' => 'SuperSicura2026!'])
        ->assertRedirect(route('dashboard'));
});

test('3rd-year student is auto-enrolled in 3rd-year courses plus only selected previous-year courses after email verification', function (): void {
    Event::fake([UserLoggedIn::class]);
    Mail::fake();

    $program = DegreeProgram::factory()->create(['name' => 'Ingegneria Informatica: Automazione', 'duration_years' => 3]);

    $y1Selected = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 1, 'name' => 'Analisi Matematica']);
    $y1Skipped = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 1, 'name' => 'Chimica']);
    $y2Selected = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 2, 'name' => 'Sistemi Operativi']);
    $y2Skipped = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 2, 'name' => 'Elettrotecnica']);
    $y3Course1 = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 3, 'name' => 'Macchine Elettriche']);
    $y3Course2 = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 3, 'name' => 'Controllo Digitale']);

    $this->post(route('identity.register.submit'), [
        'first' => 'Lucia',
        'last' => 'Esposito',
        'username' => 'l.esposito',
        'email' => 'l.esposito@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 3,
        'previous_course_ids' => [$y1Selected->id, $y2Selected->id],
        'enrollment_year' => 2024,
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $this->get($verificationUrl)->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'l.esposito@studenti.poliba.it')->firstOrFail();
    $profile = StudentProfile::query()->with('academicYear')->where('user_id', $user->id)->firstOrFail();

    expect($profile->academicYear?->year_of_study)->toBe(3);

    $enrollments = CourseEnrollment::query()->where('user_id', $user->id)->get();
    $enrolledCourseIds = $enrollments->pluck('course_id')->all();

    expect($enrolledCourseIds)->toHaveCount(4)
        ->toContain($y3Course1->id, $y3Course2->id, $y1Selected->id, $y2Selected->id)
        ->not->toContain($y1Skipped->id, $y2Skipped->id);

    expect($enrollments->every(static fn (CourseEnrollment $enrollment): bool => $enrollment->is_elective === false))->toBeTrue();
});

test('registration validates year_of_study bounds and rejects invalid previous_course_ids', function (): void {
    $program = DegreeProgram::factory()->create(['duration_years' => 3]);
    $otherProgram = DegreeProgram::factory()->create(['duration_years' => 3]);

    $y1Course = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 1]);
    $y3Course = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 3]);
    $foreignY1Course = Course::factory()->create(['degree_program_id' => $otherProgram->id, 'year_of_study' => 1]);

    // Year exceeding degree program duration
    $this->post(route('identity.register.submit'), [
        'first' => 'Anna',
        'last' => 'Neri',
        'username' => 'a.neri1',
        'email' => 'a.neri1@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 4,
    ])->assertSessionHasErrors('year_of_study');

    // Previous courses submitted while registering as 1st-year student
    $this->post(route('identity.register.submit'), [
        'first' => 'Anna',
        'last' => 'Neri',
        'username' => 'a.neri2',
        'email' => 'a.neri2@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
        'previous_course_ids' => [$y1Course->id],
    ])->assertSessionHasErrors('previous_course_ids');

    // Future-year course submitted as previous-year course
    $this->post(route('identity.register.submit'), [
        'first' => 'Anna',
        'last' => 'Neri',
        'username' => 'a.neri3',
        'email' => 'a.neri3@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 2,
        'previous_course_ids' => [$y3Course->id],
    ])->assertSessionHasErrors('previous_course_ids');

    // Foreign degree program course submitted as previous-year course
    $this->post(route('identity.register.submit'), [
        'first' => 'Anna',
        'last' => 'Neri',
        'username' => 'a.neri4',
        'email' => 'a.neri4@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 2,
        'previous_course_ids' => [$foreignY1Course->id],
    ])->assertSessionHasErrors('previous_course_ids');

    expect(User::query()->count())->toBe(0);
});

test('registration rejects emails outside @studenti.poliba.it domain', function (string $invalidEmail): void {
    Event::fake([UserLoggedIn::class]);
    Mail::fake();
    $program = DegreeProgram::factory()->create();

    $response = $this->from(route('identity.register'))->post(route('identity.register.submit'), [
        'first' => 'Giulia',
        'last' => 'Bianchi',
        'username' => 'g.bianchi',
        'email' => $invalidEmail,
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ]);

    $response->assertRedirect(route('identity.register'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
    Mail::assertNothingSent();
    Event::assertNotDispatched(UserLoggedIn::class);
})->with([
    'gmail' => 'giulia.bianchi@gmail.com',
    'poliba root' => 'giulia.bianchi@poliba.it',
    'fake suffix' => 'giulia@fakestudenti.poliba.it',
]);

test('registration rejects duplicate email, duplicate username, inactive degree program and honeypot spam', function (): void {
    $activeProgram = DegreeProgram::factory()->create();
    $inactiveProgram = DegreeProgram::factory()->inactive()->create();
    $existing = User::factory()->create([
        'username' => 'gia_usato',
        'email' => 'esistente@studenti.poliba.it',
    ]);

    $this->post(route('identity.register.submit'), [
        'first' => 'Test',
        'last' => 'User',
        'username' => $existing->username,
        'email' => $existing->email,
        'password' => 'short',
        'password_confirmation' => 'mismatch',
        'degree_program_id' => $inactiveProgram->id,
    ])->assertSessionHasErrors(['username', 'email', 'password', 'degree_program_id', 'year_of_study']);

    $this->post(route('identity.register.submit'), [
        'website_url' => 'https://spam.example',
        'first' => 'Bot',
        'last' => 'Spam',
        'username' => 'bot_user',
        'email' => 'bot@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $activeProgram->id,
        'year_of_study' => 1,
    ])->assertUnprocessable();
});

test('the email pattern stays readable for browsers when the domain has a hyphen', function (): void {
    config(['recapp.allowed_student_email_domain' => 'studenti.uni-prova.it']);

    expect(InstitutionalEmailValidator::studentClientPattern())->toBe('^[a-zA-Z0-9._%+\-]+@studenti\.uni-prova\.it$')
        ->and(InstitutionalEmailValidator::isValidStudentEmail('m.de-rossi@studenti.uni-prova.it'))->toBeTrue()
        ->and(InstitutionalEmailValidator::isValidStudentEmail('m.rossi@studenti.uniXprova.it'))->toBeFalse();
});

test('authenticated user is redirected away from registration routes', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('identity.register'))
        ->assertRedirect(route('dashboard'));
});

test('registration sends one email per address every 30 minutes and limits the requests of an IP', function (): void {
    Mail::fake();
    $program = DegreeProgram::factory()->create();
    $form = [
        'first' => 'Rita',
        'last' => 'Prova',
        'username' => 'rita.prova',
        'email' => 'rate.same@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ];

    // A form with a mistake sends nothing: it can be corrected and sent again at once
    for ($i = 0; $i < 3; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post(route('identity.register.submit'), [...$form, 'password_confirmation' => 'UnAltra2026!'])
            ->assertSessionHasErrors('password');
    }

    Mail::assertNothingSent();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->post(route('identity.register.submit'), $form)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('identity.login'));

    Mail::assertSentCount(1);

    // Per-email limit: max 1 email per 30 minutes even from a different IP
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->post(route('identity.register.submit'), $form)
        ->assertTooManyRequests();

    // Per-IP limit: max 10 requests per 30 minutes across distinct emails
    for ($i = 0; $i < 10; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post(route('identity.register.submit'), [
                'email' => sprintf('rate.ip.%d@studenti.poliba.it', $i),
                'degree_program_id' => $program->id,
                'year_of_study' => 1,
            ]);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
        ->post(route('identity.register.submit'), [
            'email' => 'rate.ip.overflow@studenti.poliba.it',
            'degree_program_id' => $program->id,
            'year_of_study' => 1,
        ])
        ->assertTooManyRequests();
});

test('clicking an old expired verification link does not delete a newly re-registered pending account', function (): void {
    Mail::fake();
    $program = DegreeProgram::factory()->create(['duration_years' => 3]);

    // First registration at t=0
    $this->post(route('identity.register.submit'), [
        'first' => 'Luca',
        'last' => 'Ferretti',
        'username' => 'l.ferretti',
        'email' => 'l.ferretti@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ])->assertRedirect(route('identity.login'));

    $oldVerificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$oldVerificationUrl): bool {
        $oldVerificationUrl = $mail->verificationUrl;

        return true;
    });

    // Advance 31 minutes so first attempt expires and rate-limit window resets
    $this->travel(31)->minutes();
    Mail::fake();

    // Re-register with the same email (on-demand purge deletes old account, new one is fresh)
    $this->post(route('identity.register.submit'), [
        'first' => 'Luca',
        'last' => 'Ferretti',
        'username' => 'l.ferretti',
        'email' => 'l.ferretti@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ])->assertRedirect(route('identity.login'));

    $newVerificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$newVerificationUrl): bool {
        $newVerificationUrl = $mail->verificationUrl;

        return true;
    });

    $newPendingUser = User::query()->where('email', 'l.ferretti@studenti.poliba.it')->firstOrFail();

    // Clicking the OLD expired link must fail WITHOUT deleting the new pending registration
    $this->get($oldVerificationUrl)
        ->assertRedirect(route('identity.register'))
        ->assertSessionHasErrors('email');

    expect(User::query()->whereKey($newPendingUser->id)->exists())->toBeTrue();

    // Clicking the NEW valid link still succeeds
    $this->get($newVerificationUrl)->assertRedirect(route('dashboard'));
    expect($newPendingUser->fresh()->email_verified_at)->not->toBeNull();
});

test('registration rolls back database changes atomically if sending the verification email fails', function (): void {
    $program = DegreeProgram::factory()->create(['duration_years' => 3]);

    Mail::shouldReceive('to')
        ->once()
        ->with('smtp.fail@studenti.poliba.it')
        ->andThrow(new RuntimeException('SMTP connection refused'));

    $registrationService = app(RegistrationService::class);

    expect(fn () => $registrationService->register([
        'first' => 'Marco',
        'last' => 'Fail',
        'username' => 'm.fail',
        'email' => 'smtp.fail@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ]))->toThrow(RuntimeException::class, 'SMTP connection refused');

    expect(User::query()->where('email', 'smtp.fail@studenti.poliba.it')->exists())->toBeFalse()
        ->and(StudentProfile::query()->count())->toBe(0)
        ->and(CourseEnrollment::query()->count())->toBe(0);
});

test('registration preselects no degree program and keeps the choice after a validation error', function (): void {
    $program = DegreeProgram::factory()->create();

    $this->get(route('identity.register'))
        ->assertOk()
        ->assertSee('<option value="">Scegli il tuo corso di laurea</option>', false)
        ->assertSee("degree_program_id: ''", false);

    $this->withSession(['_old_input' => ['degree_program_id' => (string) $program->id]])
        ->get(route('identity.register'))
        ->assertSee("degree_program_id: '{$program->id}'", false);
});

test('registration rejects a username that differs from an existing one only in case', function (): void {
    User::factory()->create(['username' => 'dario.finto']);

    $this->post(route('identity.register.submit'), ['username' => 'Dario.Finto'])
        ->assertSessionHasErrors(['username' => 'Questo username è già in uso.']);
});
