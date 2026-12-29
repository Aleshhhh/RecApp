<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Events\UserLoggedIn;
use App\Models\AccessLog;
use App\Models\SystemEventLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

test('guest can view login page', function (): void {
    $this->get(route('identity.login'))
        ->assertOk()
        ->assertViewIs('identity.login')
        ->assertSee('Accedi a RecApp');
});

test('student can log in with valid credentials, writes allowed AccessLog and dispatches UserLoggedIn', function (): void {
    Event::fake([UserLoggedIn::class]);

    $student = User::factory()->create([
        'email' => 'luca.verdi@studenti.poliba.it',
        'password' => 'PasswordSicura2026!',
    ]);

    $response = $this->post(route('identity.login.submit'), [
        'email' => 'LUCA.VERDI@studenti.poliba.it',
        'password' => 'PasswordSicura2026!',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    $this->assertAuthenticatedAs($student);

    $log = AccessLog::query()->where('user_id', $student->id)->latest('id')->firstOrFail();
    expect($log->status)->toBe(AccessStatus::Allowed)
        ->and($log->email)->toBe('luca.verdi@studenti.poliba.it');

    Event::assertDispatched(UserLoggedIn::class, static fn (UserLoggedIn $event): bool => $event->userId === $student->id);
});

test('invalid credentials fail login, log denied AccessLog and do not dispatch UserLoggedIn', function (): void {
    Event::fake([UserLoggedIn::class]);

    $student = User::factory()->create([
        'email' => 'sara.neri@studenti.poliba.it',
        'password' => 'Corretta2026!',
    ]);

    $this->from(route('identity.login'))
        ->post(route('identity.login.submit'), [
            'email' => $student->email,
            'password' => 'Sbagliata!',
        ])
        ->assertRedirect(route('identity.login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    $log = AccessLog::query()->where('email', $student->email)->latest('id')->firstOrFail();
    expect($log->status)->toBe(AccessStatus::Denied)
        ->and($log->user_id)->toBe($student->id)
        ->and($log->failure_reason)->toBe('Credenziali non valide');

    Event::assertNotDispatched(UserLoggedIn::class);
});

test('inactive account cannot log in and records denied AccessLog', function (): void {
    Event::fake([UserLoggedIn::class]);

    $inactive = User::factory()->inactive()->create([
        'email' => 'bloccato@studenti.poliba.it',
        'password' => 'Password2026!',
    ]);

    $this->from(route('identity.login'))
        ->post(route('identity.login.submit'), [
            'email' => $inactive->email,
            'password' => 'Password2026!',
        ])
        ->assertRedirect(route('identity.login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    $log = AccessLog::query()->where('user_id', $inactive->id)->latest('id')->firstOrFail();
    expect($log->status)->toBe(AccessStatus::Denied)
        ->and($log->failure_reason)->toBe('Account disattivato');

    Event::assertNotDispatched(UserLoggedIn::class);
});

test('unverified student cannot log in and expired unverified account is hard-deleted on login attempt', function (): void {
    Event::fake([UserLoggedIn::class]);

    $pending = User::factory()->unverified()->inactive()->create([
        'email' => 'in.attesa@studenti.poliba.it',
        'password' => 'Password2026!',
        'created_at' => now()->subMinutes(5),
    ]);

    $this->from(route('identity.login'))
        ->post(route('identity.login.submit'), [
            'email' => $pending->email,
            'password' => 'Password2026!',
        ])
        ->assertRedirect(route('identity.login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::query()->whereKey($pending->id)->exists())->toBeTrue();

    // After 31 minutes, attempting login triggers hard delete
    $this->travel(31)->minutes();

    $this->from(route('identity.login'))
        ->post(route('identity.login.submit'), [
            'email' => $pending->email,
            'password' => 'Password2026!',
        ])
        ->assertRedirect(route('identity.login'))
        ->assertSessionHasErrors('email');

    expect(User::query()->whereKey($pending->id)->exists())->toBeFalse();
    Event::assertNotDispatched(UserLoggedIn::class);
});

test('wrong passwords block one account for a minute, from any IP, and never the classroom around it', function (): void {
    $email = 'bruteforce@studenti.poliba.it';

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('identity.login.submit'), [
            'email' => $email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.9'])->post(route('identity.login.submit'), [
        'email' => ' BruteForce@studenti.poliba.it',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();

    // The same IP, someone else's account
    $classmate = User::factory()->create(['email' => 'compagno@studenti.poliba.it', 'password' => 'SuperSicura2026!']);
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post(route('identity.login.submit'), [
        'email' => $classmate->email,
        'password' => 'SuperSicura2026!',
    ])->assertRedirect(route('dashboard'));
});

test('authenticated user can log out cleanly and logs SystemEventLog', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('identity.logout'))
        ->assertRedirect(route('identity.login'))
        ->assertSessionHas('success');

    $this->assertGuest();
    expect(SystemEventLog::query()->where('actor_user_id', $user->id)->ofType('identity.logged_out')->exists())->toBeTrue();
});

test('guest attempting logout is redirected to login', function (): void {
    $this->post(route('identity.logout'))
        ->assertRedirect(route('identity.login'));
});

test('authenticated layout displays real user identity, real logout form, and omits demo onboarding dialog', function (): void {
    $student = User::factory()->create([
        'name' => 'Marco Esposito',
        'username' => 'marco_esposito',
    ]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Marco Esposito')
        ->assertSee('@marco_esposito')
        ->assertSee('action="'.route('identity.logout').'"', false)
        ->assertDontSee('Giulia Rinaldi')
        ->assertDontSee('$store.recapp.logout()', false)
        ->assertDontSee('Ricomincia le missioni');
});
