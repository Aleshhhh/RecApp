<?php

declare(strict_types=1);

use App\Contracts\SystemParameterContract;
use App\Events\MaterialUploaded;
use App\Events\UserLoggedIn;
use App\Models\SystemEventLog;
use App\Models\SystemParameter;
use App\Models\User;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login and students receive 403 Forbidden on Admin panel routes', function (): void {
    $parameter = SystemParameter::factory()->create([
        'key' => 'upload.max_file_size_mb',
        'value' => '100',
        'type' => 'int',
    ]);

    $this->get(route('admin.dashboard'))->assertRedirect(route('identity.login'));
    $this->patch(route('admin.parameters.update', $parameter), ['value' => '120'])
        ->assertRedirect(route('identity.login'));

    $student = User::factory()->create();

    $this->actingAs($student)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($student)
        ->patch(route('admin.parameters.update', $parameter), ['value' => '120'])
        ->assertForbidden();
});

test('admin login redirects to admin dashboard and renders parameters, event logs and filters', function (): void {
    $this->seed(SystemParameterSeeder::class);

    $admin = User::factory()->admin()->create([
        'email' => 'admin@poliba.it',
        'password' => 'AdminSicura2026!',
    ]);

    $this->post(route('identity.login.submit'), [
        'email' => 'admin@poliba.it',
        'password' => 'AdminSicura2026!',
    ])->assertRedirect(route('admin.dashboard'));

    SystemEventLog::factory()->create([
        'actor_user_id' => $admin->id,
        'event_type' => 'security.audit',
        'level' => 'warning',
        'description' => 'Segnalazione sicurezza filtrabile',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['event_type' => 'security.audit', 'level' => 'warning', 'q' => 'filtrabile']))
        ->assertOk()
        ->assertViewIs('admin.index')
        ->assertSee('Pannello Amministrazione')
        ->assertSee('upload.max_file_size_mb')
        ->assertSee('Segnalazione sicurezza filtrabile');
});

test('admin can update SystemParameter with typed validation, cache refresh and audit log', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $admin = User::factory()->admin()->create();

    $intParam = SystemParameter::query()->where('key', 'upload.max_file_size_mb')->firstOrFail();
    $floatParam = SystemParameter::query()->where('key', 'study_plans.quiz_pass_threshold_percent')->firstOrFail();
    $jsonParam = SystemParameter::query()->where('key', 'gamification.streak_bonuses')->firstOrFail();

    $this->actingAs($admin)
        ->patch(route('admin.parameters.update', $intParam), ['value' => '150'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->patch(route('admin.parameters.update', $floatParam), ['value' => '80.5'])
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($admin)
        ->patch(route('admin.parameters.update', $jsonParam), ['value' => '{"5":30,"10":60}'])
        ->assertRedirect(route('admin.dashboard'));

    $service = app()->make(SystemParameterContract::class);

    expect($service->getInt('upload.max_file_size_mb', 0))->toBe(150)
        ->and($service->getFloat('study_plans.quiz_pass_threshold_percent', 0.0))->toBe(80.5)
        ->and($service->get('gamification.streak_bonuses'))->toBe(['5' => 30, '10' => 60]);

    expect(SystemEventLog::query()
        ->where('actor_user_id', $admin->id)
        ->ofType('system_parameter.updated')
        ->count())->toBe(3);
});

test('admin parameter update rejects invalid value types with validation errors', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $admin = User::factory()->admin()->create();

    $intParam = SystemParameter::query()->where('key', 'upload.max_file_size_mb')->firstOrFail();
    $jsonParam = SystemParameter::query()->where('key', 'gamification.streak_bonuses')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('admin.dashboard'))
        ->patch(route('admin.parameters.update', $intParam), ['value' => 'non-un-numero'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors('value');

    $this->actingAs($admin)
        ->from(route('admin.dashboard'))
        ->patch(route('admin.parameters.update', $jsonParam), ['value' => '{json-rotto'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors('value');
});

test('Admin domain event listeners record UserLoggedIn and MaterialUploaded in system_event_logs', function (): void {
    $student = User::factory()->create();
    $now = new DateTimeImmutable;

    UserLoggedIn::dispatch($student->id, $now, '10.0.0.5');
    MaterialUploaded::dispatch(99, 12, $student->id, $now);

    expect(SystemEventLog::query()
        ->where('actor_user_id', $student->id)
        ->ofType('identity.user_logged_in')
        ->where('ip_address', '10.0.0.5')
        ->exists())->toBeTrue();

    $uploadLog = SystemEventLog::query()
        ->where('actor_user_id', $student->id)
        ->ofType('materials.uploaded')
        ->latest('id')
        ->firstOrFail();

    expect($uploadLog->context)->toMatchArray([
        'material_id' => 99,
        'course_id' => 12,
    ]);
});
