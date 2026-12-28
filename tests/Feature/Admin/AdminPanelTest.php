<?php

declare(strict_types=1);

use App\Contracts\SystemParameterContract;
use App\Events\MaterialUploaded;
use App\Events\UserLoggedIn;
use App\Models\Course;
use App\Models\DegreeProgram;
use App\Models\SystemEventLog;
use App\Models\SystemParameter;
use App\Models\User;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;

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
        ->patch(route('admin.parameters.update', $intParam), ['value' => '105'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->patch(route('admin.parameters.update', $floatParam), ['value' => '80.5'])
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($admin)
        ->patch(route('admin.parameters.update', $jsonParam), ['value' => '{"5":30,"10":60}'])
        ->assertRedirect(route('admin.dashboard'));

    $service = app()->make(SystemParameterContract::class);

    expect($service->getInt('upload.max_file_size_mb', 0))->toBe(105)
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

test('admin parameter update enforces the allowed range of each key', function (string $key, string $value, bool $valid): void {
    $this->seed(SystemParameterSeeder::class);
    $parameter = SystemParameter::query()->where('key', $key)->firstOrFail();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.parameters.update', $parameter), ['value' => $value]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('value');
})->with([
    ['study_plans.quiz_pass_threshold_percent', '0', false],
    ['study_plans.quiz_pass_threshold_percent', '1', true],
    ['study_plans.quiz_pass_threshold_percent', '100', true],
    ['study_plans.quiz_pass_threshold_percent', '150', false],
    ['upload.max_file_size_mb', '-5', false],
    ['upload.max_file_size_mb', '105', true],
    ['upload.max_file_size_mb', '106', false],
    ['upload.max_file_size_mb', '1e2', false],
    ['upload.daily_quota_per_student', '0', false],
    ['upload.daily_quota_per_student', '1001', false],
    ['gamification.points.login', '-100', false],
    ['gamification.points.login', '0', true],
    ['gamification.points.quiz_completed', '1001', false],
    ['gamification.daily_cap.material_uploaded', '-1', false],
    ['gamification.daily_missions.all_completed_bonus', '1001', false],
    ['gamification.daily_missions.count', '0', false],
    ['gamification.daily_missions.count', '10', true],
    ['gamification.daily_missions.count', '11', false],
    ['gamification.streak_bonuses', '[]', false],
    ['gamification.streak_bonuses', '{}', false],
    ['gamification.streak_bonuses', '[25,50]', false],
    ['gamification.streak_bonuses', '{"0":25}', false],
    ['gamification.streak_bonuses', '{"1.5":25}', false],
    ['gamification.streak_bonuses', '{"5":-1}', false],
    ['gamification.streak_bonuses', '{"5":10001}', false],
    ['gamification.streak_bonuses', '{"5":2.5}', false],
    ['gamification.streak_bonuses', '{"5":"25"}', false],
    ['gamification.streak_bonuses', '{"1":0,"5":10000}', true],
]);

test('admin course list is searchable, paginated and keeps its position after archiving', function (): void {
    $admin = User::factory()->admin()->create();
    $program = DegreeProgram::factory()->create();
    foreach (range(1, 25) as $i) {
        Course::factory()->create([
            'degree_program_id' => $program->id,
            'code' => sprintf('ZZ%03d', $i),
            'name' => sprintf('Materia numero %03d', $i),
        ]);
    }

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()->assertSee('ZZ020')->assertDontSee('ZZ021');
    $this->actingAs($admin)->get(route('admin.dashboard', ['courses_page' => 2]))
        ->assertOk()->assertSee('ZZ021')->assertDontSee('ZZ020');
    $this->actingAs($admin)->get(route('admin.dashboard', ['course_q' => 'zz00']))
        ->assertOk()->assertSee('ZZ009')->assertDontSee('ZZ010');
    $this->actingAs($admin)->get(route('admin.dashboard', ['course_q' => 'MATERIA NUMERO 025']))
        ->assertOk()->assertSee('ZZ025')->assertDontSee('ZZ001');

    $course = Course::query()->where('code', 'ZZ021')->firstOrFail();
    $position = ['course_q' => 'materia', 'courses_page' => 2];
    $back = route('admin.dashboard', $position).'#insegnamenti';

    $this->actingAs($admin)
        ->post(route('admin.courses.archive', ['course' => $course] + $position))
        ->assertRedirect($back);
    $this->actingAs($admin)
        ->delete(route('admin.courses.restore', ['course' => $course] + $position))
        ->assertRedirect($back);
});

test('every event the site records has an Italian name in the log', function (): void {
    $code = implode('', array_map(file_get_contents(...), array_merge(glob(app_path('Services/*/*.php')) ?: [], glob(app_path('Listeners/*/*.php')) ?: [])));
    preg_match_all("/'event_type' => '([a-z_]+\\.[a-z_]+)'/", $code, $found);
    $types = array_unique($found[1]);

    expect($types)->toHaveCount(13);
    foreach ($types as $type) {
        expect(Lang::has("events.{$type}"))->toBeTrue("Manca il nome di {$type} in lang/it/events.php");
    }

    SystemEventLog::factory()->create(['event_type' => 'materials.uploaded']);
    SystemEventLog::factory()->create(['event_type' => 'legacy.unknown']);
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()
        ->assertSee('<option value="materials.uploaded" >Materiale caricato</option>', false)
        ->assertSee('<option value="legacy.unknown" >legacy.unknown</option>', false);
});
