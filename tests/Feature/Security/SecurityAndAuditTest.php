<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Events\MaterialUploaded;
use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\StoredFile;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\SystemParameter;
use App\Models\User;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('UserPolicy strictly restricts profile update and account deletion to the account owner', function (): void {
    $studentA = User::factory()->create();
    $studentB = User::factory()->create();
    $admin = User::factory()->admin()->create();

    expect(Gate::forUser($studentA)->allows('update', $studentA))->toBeTrue()
        ->and(Gate::forUser($studentA)->allows('delete', $studentA))->toBeTrue()
        ->and(Gate::forUser($studentA)->denies('update', $studentB))->toBeTrue()
        ->and(Gate::forUser($studentA)->denies('delete', $studentB))->toBeTrue()
        ->and(Gate::forUser($admin)->denies('update', $studentA))->toBeTrue()
        ->and(Gate::forUser($admin)->denies('delete', $studentA))->toBeTrue();
});

test('SystemParameterPolicy allows only active administrators and denies students and inactive admins', function (): void {
    $activeAdmin = User::factory()->admin()->create();
    $inactiveAdmin = User::factory()->admin()->inactive()->create();
    $student = User::factory()->create();
    $parameter = SystemParameter::factory()->create([
        'key' => 'audit.policy_check',
        'value' => '1',
        'type' => 'int',
    ]);

    expect(Gate::forUser($activeAdmin)->allows('viewAny', SystemParameter::class))->toBeTrue()
        ->and(Gate::forUser($activeAdmin)->allows('update', $parameter))->toBeTrue()
        ->and(Gate::forUser($inactiveAdmin)->denies('viewAny', SystemParameter::class))->toBeTrue()
        ->and(Gate::forUser($inactiveAdmin)->denies('update', $parameter))->toBeTrue()
        ->and(Gate::forUser($student)->denies('viewAny', SystemParameter::class))->toBeTrue()
        ->and(Gate::forUser($student)->denies('update', $parameter))->toBeTrue();
});

test('route-level authorization matrix enforces guest, auth and active admin boundaries', function (): void {
    $parameter = SystemParameter::factory()->create([
        'key' => 'upload.max_file_size_mb',
        'value' => '100',
        'type' => 'int',
    ]);
    $student = User::factory()->create();
    $inactiveAdmin = User::factory()->admin()->inactive()->create();
    $activeAdmin = User::factory()->admin()->create();

    // Guests cannot access protected Identity or Admin endpoints
    $this->get(route('identity.profile'))->assertRedirect(route('identity.login'));
    $this->get(route('identity.settings'))->assertRedirect(route('identity.login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('identity.login'));
    $this->patch(route('admin.parameters.update', $parameter), ['value' => '150'])
        ->assertRedirect(route('identity.login'));

    // Authenticated students are redirected away from guest auth pages and get 403 on Admin
    $this->actingAs($student)->get(route('identity.login'))->assertRedirect(route('dashboard'));
    $this->actingAs($student)->get(route('identity.register'))->assertRedirect(route('dashboard'));
    $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($student)->patch(route('admin.parameters.update', $parameter), ['value' => '150'])->assertForbidden();

    // Inactive admin is denied with 403 Forbidden
    $this->actingAs($inactiveAdmin)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($inactiveAdmin)->patch(route('admin.parameters.update', $parameter), ['value' => '150'])->assertForbidden();

    // Active admin succeeds
    $this->actingAs($activeAdmin)->get(route('admin.dashboard'))->assertOk();
});

test('honeypot middleware blocks automated submissions across all mutating Identity endpoints', function (): void {
    $student = User::factory()->create(['password' => 'Sicura2026!']);

    $this->post(route('identity.login.submit'), [
        'website_url' => 'https://bot.example',
        'email' => $student->email,
        'password' => 'Sicura2026!',
    ])->assertUnprocessable();

    $this->actingAs($student)->patch(route('identity.profile.update'), [
        'website_url' => 'https://bot.example',
        'name' => 'Bot User',
        'username' => 'bot.user',
    ])->assertUnprocessable();

    $this->actingAs($student)->delete(route('identity.profile.destroy'), [
        'website_url' => 'https://bot.example',
        'current_password' => 'Sicura2026!',
    ])->assertUnprocessable();

    expect(User::query()->whereKey($student->id)->exists())->toBeTrue();
});

test('User serialization exposes only what other students may see', function (): void {
    $user = User::factory()->create();

    expect(array_keys($user->fresh()->load('studentProfile')->toArray()))->toBe(['id', 'name', 'username']);
});

test('materials JSON does not leak the email or activity of their authors', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create(['email' => 'autore@studenti.poliba.it']);
    $reader = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $reader->id, 'course_id' => $course->id]);
    Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);

    $response = $this->actingAs($reader)->getJson(route('materials.index'))->assertOk();

    expect($response->getContent())
        ->toContain($author->username)
        ->not->toContain('autore@studenti.poliba.it')
        ->not->toContain('last_login_date')
        ->not->toContain('total_points');
});

test('GDPR deletion cascades across Identity and Materials without breaking shared educational materials or leaking PII', function (): void {
    $ownProgram = DegreeProgram::factory()->create();
    $otherProgram = DegreeProgram::factory()->create();
    $ownCourse = Course::factory()->create(['degree_program_id' => $ownProgram->id]);
    $electiveCourse = Course::factory()->create(['degree_program_id' => $otherProgram->id]);

    $student = User::factory()->create([
        'name' => 'Lorenzo Esposito',
        'email' => 'l.esposito@studenti.poliba.it',
        'password' => 'GdprCascade2026!',
    ]);
    $profile = StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $ownProgram->id,
    ]);
    $curriculumEnrollment = CourseEnrollment::factory()->create([
        'user_id' => $student->id,
        'course_id' => $ownCourse->id,
        'is_elective' => false,
    ]);
    $electiveEnrollment = CourseEnrollment::factory()->create([
        'user_id' => $student->id,
        'course_id' => $electiveCourse->id,
        'is_elective' => true,
    ]);

    // Track B shared artifacts authored/uploaded by this student
    $storedFile = StoredFile::factory()->create(['uploader_id' => $student->id]);
    $material = Material::factory()->create([
        'course_id' => $ownCourse->id,
        'author_id' => $student->id,
        'stored_file_id' => $storedFile->id,
    ]);

    // Both linked and unlinked AccessLogs referencing student's PII
    $allowedAccess = AccessLog::factory()->allowed()->create([
        'user_id' => $student->id,
        'email' => $student->email,
        'ip_address' => '10.10.10.25',
        'user_agent' => 'RecApp-Browser/1.0',
    ]);
    $deniedUnlinkedAccess = AccessLog::factory()->denied()->create([
        'user_id' => null,
        'email' => $student->email,
        'ip_address' => '10.10.10.26',
        'user_agent' => 'RecApp-Browser/1.0',
    ]);
    $priorSystemLog = SystemEventLog::factory()->create([
        'actor_user_id' => $student->id,
        'event_type' => 'identity.profile_updated',
    ]);

    $this->actingAs($student)
        ->delete(route('identity.profile.destroy'), [
            'current_password' => 'GdprCascade2026!',
        ])
        ->assertRedirect(route('home'));

    $this->assertGuest();

    // Personal identity records and enrollments cascaded
    expect(User::query()->whereKey($student->id)->exists())->toBeFalse()
        ->and(StudentProfile::query()->whereKey($profile->id)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->whereKey($curriculumEnrollment->id)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->whereKey($electiveEnrollment->id)->exists())->toBeFalse();

    // Community-shared Materials and StoredFiles preserved with anonymized author/uploader FKs
    $freshFile = StoredFile::query()->findOrFail($storedFile->id);
    $freshMaterial = Material::query()->findOrFail($material->id);
    expect($freshFile->uploader_id)->toBeNull()
        ->and($freshMaterial->author_id)->toBeNull();

    // All AccessLogs (both by user_id and by email) fully anonymized
    $expectedAnonEmail = sprintf('deleted-user-%d@anonymized.local', $student->id);
    foreach ([$allowedAccess->id, $deniedUnlinkedAccess->id] as $logId) {
        $log = AccessLog::query()->findOrFail($logId);
        expect($log->user_id)->toBeNull()
            ->and($log->email)->toBe($expectedAnonEmail)
            ->and($log->ip_address)->toBeNull()
            ->and($log->user_agent)->toBeNull();
    }

    // Prior SystemEventLog survives with null actor_user_id
    expect(SystemEventLog::query()->findOrFail($priorSystemLog->id)->actor_user_id)->toBeNull();

    // GDPR audit event contains no PII (no email, no name, no IP)
    $gdprLog = SystemEventLog::query()->ofType('identity.gdpr_account_deleted')->latest('id')->firstOrFail();
    $encodedGdprLog = json_encode($gdprLog->toArray(), JSON_THROW_ON_ERROR);
    expect($gdprLog->actor_user_id)->toBeNull()
        ->and($gdprLog->ip_address)->toBeNull()
        ->and($encodedGdprLog)
        ->not->toContain('l.esposito@studenti.poliba.it')
        ->not->toContain('Lorenzo Esposito');
});

test('an active administrator can delete own account when another active administrator exists', function (): void {
    $adminA = User::factory()->admin()->create(['password' => 'AdminAlpha2026!']);
    $adminB = User::factory()->admin()->create(['password' => 'AdminBeta2026!']);

    $this->actingAs($adminA)
        ->delete(route('identity.profile.destroy'), [
            'current_password' => 'AdminAlpha2026!',
        ])
        ->assertRedirect(route('home'));

    expect(User::query()->whereKey($adminA->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey($adminB->id)->exists())->toBeTrue();
});

test('full user and admin lifecycle populates the complete Admin audit log chain with zero N+1 errors', function (): void {
    $this->seed(SystemParameterSeeder::class);

    $program = DegreeProgram::factory()->create(['name' => 'Ingegneria Gestionale']);
    $course = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 1]);
    $admin = User::factory()->admin()->create(['password' => 'AdminAudit2026!']);

    // 1. Register student (auto-enrolls + sends email link + verifies -> logs identity.registered + identity.user_logged_in)
    Mail::fake();

    $this->post(route('identity.register.submit'), [
        'first' => 'Chiara',
        'last' => 'Moretti',
        'username' => 'c.moretti',
        'email' => 'c.moretti@studenti.poliba.it',
        'password' => 'ChiaraPass2026!',
        'password_confirmation' => 'ChiaraPass2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $this->get($verificationUrl)->assertRedirect(route('dashboard'));

    $student = User::query()->where('email', 'c.moretti@studenti.poliba.it')->firstOrFail();

    // 2. Update profile (logs identity.profile_updated)
    $this->actingAs($student)->patch(route('identity.profile.update'), [
        'name' => 'Chiara Moretti',
        'username' => 'chiara.moretti',
    ])->assertRedirect(route('identity.profile'));

    // 3. Logout (logs identity.logged_out)
    $this->actingAs($student)->post(route('identity.logout'))
        ->assertRedirect(route('identity.login'));

    // 4. Failed login attempt (logs AccessLog denied) + valid login (logs identity.user_logged_in + AccessLog allowed)
    $this->post(route('identity.login.submit'), [
        'email' => 'c.moretti@studenti.poliba.it',
        'password' => 'Errata!',
    ])->assertSessionHasErrors('email');

    $this->post(route('identity.login.submit'), [
        'email' => 'c.moretti@studenti.poliba.it',
        'password' => 'ChiaraPass2026!',
    ])->assertRedirect(route('dashboard'));

    // 5. MaterialUploaded domain event (Admin listener logs materials.uploaded)
    MaterialUploaded::dispatch(501, $course->id, $student->id, new DateTimeImmutable);

    // 6. Admin updates a SystemParameter (logs system_parameter.updated)
    $param = SystemParameter::query()->where('key', 'upload.max_file_size_mb')->firstOrFail();
    $this->actingAs($admin)
        ->patch(route('admin.parameters.update', $param), ['value' => '105'])
        ->assertRedirect(route('admin.dashboard'));

    $recordedEventTypes = SystemEventLog::query()->pluck('event_type')->unique()->all();

    expect($recordedEventTypes)->toContain(
        'identity.registered',
        'identity.user_logged_in',
        'identity.profile_updated',
        'identity.logged_out',
        'materials.uploaded',
        'system_parameter.updated',
    );

    expect(AccessLog::query()->where('status', AccessStatus::Allowed->value)->count())->toBeGreaterThanOrEqual(2)
        ->and(AccessLog::query()->where('status', AccessStatus::Denied->value)->count())->toBe(1);

    // 7. Admin dashboard renders cleanly with strict lazy-loading active (no N+1 violations)
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('system_parameter.updated')
        ->assertSee('materials.uploaded')
        ->assertSee('identity.registered');
});
