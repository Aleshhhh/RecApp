<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Events\UserLoggedIn;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

test('guest can view registration page with active degree programs', function (): void {
    $activeProgram = DegreeProgram::factory()->create(['name' => 'Ingegneria Informatica', 'is_active' => true]);
    $inactiveProgram = DegreeProgram::factory()->inactive()->create(['name' => 'Corso Archiviato']);

    $response = $this->get(route('identity.register'));

    $response->assertOk()
        ->assertViewIs('identity.register')
        ->assertSee($activeProgram->name)
        ->assertDontSee($inactiveProgram->name)
        ->assertSee('Email universitaria (@studenti.poliba.it)')
        ->assertDontSee('<?php', false);
});

test('student can register with @studenti.poliba.it email and is automatically enrolled only in active courses of their current year', function (): void {
    Event::fake([UserLoggedIn::class]);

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

    $response->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    $user = User::query()->where('email', 'm.rossi@studenti.poliba.it')->firstOrFail();

    $this->assertAuthenticatedAs($user);

    expect($user->name)->toBe('Mario Rossi')
        ->and($user->username)->toBe('m.rossi99')
        ->and($user->role)->toBe(UserRole::Student)
        ->and($user->is_active)->toBeTrue();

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

test('3rd-year student is auto-enrolled in 3rd-year courses plus only selected previous-year courses', function (): void {
    Event::fake([UserLoggedIn::class]);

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
    ])->assertRedirect(route('dashboard'));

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

test('authenticated user is redirected away from registration routes', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('identity.register'))
        ->assertRedirect(route('dashboard'));
});

test('registration endpoint enforces rate limiting', function (): void {
    $program = DegreeProgram::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->post(route('identity.register.submit'), [
            'email' => 'invalid@gmail.com',
            'degree_program_id' => $program->id,
            'year_of_study' => 1,
        ]);
    }

    $this->post(route('identity.register.submit'), [
        'email' => 'invalid@gmail.com',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ])->assertTooManyRequests();
});
