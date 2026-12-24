<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login from profile and settings routes', function (): void {
    $this->get(route('identity.profile'))->assertRedirect(route('identity.login'));
    $this->patch(route('identity.profile.update'))->assertRedirect(route('identity.login'));
    $this->delete(route('identity.profile.destroy'))->assertRedirect(route('identity.login'));
    $this->get(route('identity.settings'))->assertRedirect(route('identity.login'));
});

test('authenticated student can view and update profile atomically', function (): void {
    $program = DegreeProgram::factory()->create(['name' => 'Ingegneria Informatica']);
    $course = Course::factory()->create(['degree_program_id' => $program->id]);

    $student = User::factory()->create([
        'name' => 'Anna Verdi',
        'username' => 'a.verdi',
    ]);
    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $program->id,
        'enrollment_year' => 2024,
    ]);
    CourseEnrollment::factory()->create([
        'user_id' => $student->id,
        'course_id' => $course->id,
    ]);

    $this->actingAs($student)
        ->get(route('identity.profile'))
        ->assertOk()
        ->assertViewIs('identity.profile')
        ->assertSee('Anna Verdi')
        ->assertSee('Ingegneria Informatica')
        ->assertSee('1 insegnamenti attivi');

    $this->actingAs($student)
        ->patch(route('identity.profile.update'), [
            'first' => 'Anna Maria',
            'last' => 'Verdi',
            'username' => 'am.verdi',
            'enrollment_year' => 2025,
            'matriculation_number' => '801122',
            'bio' => 'Appassionata di sistemi distribuiti.',
        ])
        ->assertRedirect(route('identity.profile'))
        ->assertSessionHas('success');

    $fresh = User::query()->with('studentProfile')->findOrFail($student->id);

    expect($fresh->name)->toBe('Anna Maria Verdi')
        ->and($fresh->username)->toBe('am.verdi')
        ->and($fresh->studentProfile?->enrollment_year)->toBe(2025)
        ->and($fresh->studentProfile?->matriculation_number)->toBe('801122')
        ->and($fresh->studentProfile?->bio)->toBe('Appassionata di sistemi distribuiti.');

    expect(SystemEventLog::query()->where('actor_user_id', $student->id)->ofType('identity.profile_updated')->exists())->toBeTrue();
});

test('profile update rejects duplicate username owned by another user', function (): void {
    $other = User::factory()->create(['username' => 'occupato_01']);
    $student = User::factory()->create(['username' => 'mio_user']);

    $this->actingAs($student)
        ->from(route('identity.profile'))
        ->patch(route('identity.profile.update'), [
            'first' => 'Marco',
            'last' => 'Neri',
            'username' => $other->username,
        ])
        ->assertRedirect(route('identity.profile'))
        ->assertSessionHasErrors('username');
});

test('student can delete own account per GDPR RNF-3.6 cascading data and anonymizing access logs', function (): void {
    $program = DegreeProgram::factory()->create();
    $course = Course::factory()->create(['degree_program_id' => $program->id]);

    $student = User::factory()->create([
        'email' => 'gdpr.test@studenti.poliba.it',
        'password' => 'ConfermaGdpr2026!',
    ]);
    $profile = StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $program->id,
    ]);
    $enrollment = CourseEnrollment::factory()->create([
        'user_id' => $student->id,
        'course_id' => $course->id,
    ]);
    $accessLog = AccessLog::factory()->create([
        'user_id' => $student->id,
        'email' => $student->email,
        'status' => AccessStatus::Allowed,
        'ip_address' => '192.168.1.50',
        'user_agent' => 'Mozilla/5.0 Test',
    ]);

    $this->actingAs($student)
        ->get(route('identity.settings'))
        ->assertOk()
        ->assertSee('Eliminazione account (GDPR');

    $this->actingAs($student)
        ->delete(route('identity.profile.destroy'), [
            'current_password' => 'ConfermaGdpr2026!',
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHas('success');

    $this->assertGuest();

    expect(User::query()->whereKey($student->id)->exists())->toBeFalse()
        ->and(StudentProfile::query()->whereKey($profile->id)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->whereKey($enrollment->id)->exists())->toBeFalse();

    $anonymizedAccessLog = AccessLog::query()->findOrFail($accessLog->id);
    expect($anonymizedAccessLog->user_id)->toBeNull()
        ->and($anonymizedAccessLog->email)->toBe(sprintf('deleted-user-%d@anonymized.local', $student->id))
        ->and($anonymizedAccessLog->ip_address)->toBeNull()
        ->and($anonymizedAccessLog->user_agent)->toBeNull();

    $gdprLog = SystemEventLog::query()->ofType('identity.gdpr_account_deleted')->latest('id')->firstOrFail();
    expect($gdprLog->actor_user_id)->toBeNull()
        ->and($gdprLog->context)->toEqual([
            'deleted_user_id' => $student->id,
            'role' => 'student',
        ]);
});

test('GDPR account deletion rejects wrong current password and prevents deleting the sole active admin', function (): void {
    $student = User::factory()->create(['password' => 'Giusta2026!']);

    $this->actingAs($student)
        ->from(route('identity.settings'))
        ->delete(route('identity.profile.destroy'), [
            'current_password' => 'Errata!',
        ])
        ->assertRedirect(route('identity.settings'))
        ->assertSessionHasErrors('current_password');

    expect(User::query()->whereKey($student->id)->exists())->toBeTrue();

    $soleAdmin = User::factory()->admin()->create(['password' => 'AdminPass2026!']);

    $this->actingAs($soleAdmin)
        ->from(route('identity.settings'))
        ->delete(route('identity.profile.destroy'), [
            'current_password' => 'AdminPass2026!',
        ])
        ->assertRedirect(route('identity.settings'))
        ->assertSessionHasErrors('current_password');

    expect(User::query()->whereKey($soleAdmin->id)->exists())->toBeTrue();
});
