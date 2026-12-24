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

test('student can register with @studenti.poliba.it email and is automatically enrolled in active CdL courses', function (): void {
    Event::fake([UserLoggedIn::class]);

    $ownProgram = DegreeProgram::factory()->create(['name' => 'Ingegneria Informatica']);
    $otherProgram = DegreeProgram::factory()->create(['name' => 'Ingegneria Meccanica']);

    $activeCourse1 = Course::factory()->create(['degree_program_id' => $ownProgram->id, 'is_active' => true]);
    $activeCourse2 = Course::factory()->create(['degree_program_id' => $ownProgram->id, 'is_active' => true]);
    $inactiveCourse = Course::factory()->inactive()->create(['degree_program_id' => $ownProgram->id]);
    $externalCourse = Course::factory()->create(['degree_program_id' => $otherProgram->id, 'is_active' => true]);

    $response = $this->post(route('identity.register.submit'), [
        'first' => 'Mario',
        'last' => 'Rossi',
        'username' => 'm.rossi99',
        'email' => 'M.ROSSI@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $ownProgram->id,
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

    $profile = StudentProfile::query()->where('user_id', $user->id)->firstOrFail();
    expect($profile->degree_program_id)->toBe($ownProgram->id)
        ->and($profile->enrollment_year)->toBe(2025)
        ->and($profile->matriculation_number)->toBe('751234');

    $enrolledCourseIds = CourseEnrollment::query()
        ->where('user_id', $user->id)
        ->pluck('course_id')
        ->all();

    expect($enrolledCourseIds)->toHaveCount(2)
        ->toContain($activeCourse1->id, $activeCourse2->id)
        ->not->toContain($inactiveCourse->id, $externalCourse->id);

    expect(AccessLog::query()->where('user_id', $user->id)->where('status', AccessStatus::Allowed->value)->exists())->toBeTrue();
    expect(SystemEventLog::query()->where('actor_user_id', $user->id)->ofType('identity.registered')->exists())->toBeTrue();

    Event::assertDispatched(UserLoggedIn::class, static fn (UserLoggedIn $event): bool => $event->userId === $user->id);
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
    ])->assertSessionHasErrors(['username', 'email', 'password', 'degree_program_id']);

    $this->post(route('identity.register.submit'), [
        'website_url' => 'https://spam.example',
        'first' => 'Bot',
        'last' => 'Spam',
        'username' => 'bot_user',
        'email' => 'bot@studenti.poliba.it',
        'password' => 'SuperSicura2026!',
        'password_confirmation' => 'SuperSicura2026!',
        'degree_program_id' => $activeProgram->id,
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
        ]);
    }

    $this->post(route('identity.register.submit'), [
        'email' => 'invalid@gmail.com',
        'degree_program_id' => $program->id,
    ])->assertTooManyRequests();
});
