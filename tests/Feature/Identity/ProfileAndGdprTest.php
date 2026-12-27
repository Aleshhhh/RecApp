<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\StudentAcademicYear;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Identity\AcademicYearResolver;
use Carbon\CarbonImmutable;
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
            'name' => 'Anna Maria Verdi',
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
            'name' => 'Marco Neri',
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

test('updating study year in profile automatically updates enrollment year and vice versa', function (): void {
    $currentAcademicYear = AcademicYearResolver::currentAcademicYear();
    $program = DegreeProgram::factory()->create(['duration_years' => 3]);
    $year1Course = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 1]);
    $year3Course = Course::factory()->create(['degree_program_id' => $program->id, 'year_of_study' => 3]);

    $student = User::factory()->create([
        'name' => 'Luca Neri',
        'username' => 'l.neri',
    ]);
    $profile = StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $program->id,
        'enrollment_year' => $currentAcademicYear,
    ]);
    StudentAcademicYear::query()->create([
        'student_profile_id' => $profile->id,
        'year_of_study' => 1,
    ]);
    CourseEnrollment::factory()->create([
        'user_id' => $student->id,
        'course_id' => $year1Course->id,
    ]);

    // 1. Change study year 1 -> 3 (with old enrollment_year unchanged) => enrollment_year auto-syncs to currentAcademicYear - 2
    $this->actingAs($student)
        ->patch(route('identity.profile.update'), [
            'name' => 'Luca Neri',
            'username' => 'l.neri',
            'year_of_study' => 3,
            'enrollment_year' => $currentAcademicYear,
            'enroll_year_courses' => true,
        ])
        ->assertRedirect(route('identity.profile'));

    $profile->refresh()->load('academicYear');
    expect($profile->academicYear?->year_of_study)->toBe(3)
        ->and($profile->enrollment_year)->toBe($currentAcademicYear - 2);

    // Optional auto-enrollment adds 3rd-year courses without removing 1st-year course
    $enrolledCourseIds = CourseEnrollment::query()->where('user_id', $student->id)->pluck('course_id')->all();
    expect($enrolledCourseIds)->toContain($year1Course->id, $year3Course->id);

    // 2. Change enrollment_year -> currentAcademicYear - 1 (with old year_of_study unchanged) => year_of_study auto-syncs to 2
    $this->actingAs($student)
        ->patch(route('identity.profile.update'), [
            'name' => 'Luca Neri',
            'username' => 'l.neri',
            'year_of_study' => 3,
            'enrollment_year' => $currentAcademicYear - 1,
        ])
        ->assertRedirect(route('identity.profile'));

    $profile->refresh()->load('academicYear');
    expect($profile->enrollment_year)->toBe($currentAcademicYear - 1)
        ->and($profile->academicYear?->year_of_study)->toBe(2);

    // 3. Out-of-bounds study year (> duration_years) is rejected
    $this->actingAs($student)
        ->from(route('identity.profile'))
        ->patch(route('identity.profile.update'), [
            'name' => 'Luca Neri',
            'username' => 'l.neri',
            'year_of_study' => 4,
        ])
        ->assertRedirect(route('identity.profile'))
        ->assertSessionHasErrors('year_of_study');
});

test('academic year resolver handles Italian September academic calendar boundary and fuori corso clamping', function (): void {
    $august = CarbonImmutable::create(2026, 8, 31, 12, 0, 0, 'Europe/Rome');
    $september = CarbonImmutable::create(2026, 9, 1, 12, 0, 0, 'Europe/Rome');

    expect(AcademicYearResolver::currentAcademicYear($august))->toBe(2025)
        ->and(AcademicYearResolver::currentAcademicYear($september))->toBe(2026)
        ->and(AcademicYearResolver::enrollmentYearForStudyYear(1, $september))->toBe(2026)
        ->and(AcademicYearResolver::enrollmentYearForStudyYear(2, $september))->toBe(2025)
        ->and(AcademicYearResolver::enrollmentYearForStudyYear(3, $september))->toBe(2024)
        ->and(AcademicYearResolver::studyYearForEnrollmentYear(2026, 3, $september))->toBe(1)
        ->and(AcademicYearResolver::studyYearForEnrollmentYear(2025, 3, $september))->toBe(2)
        ->and(AcademicYearResolver::studyYearForEnrollmentYear(2024, 3, $september))->toBe(3)
        ->and(AcademicYearResolver::studyYearForEnrollmentYear(2020, 3, $september))->toBe(3);
});

test('account deletion erases the IP from event logs and removes private study plans only', function (): void {
    $student = User::factory()->create(['password' => 'ConfermaGdpr2026!']);
    $private = StudyPlan::factory()->create(['author_id' => $student->id, 'is_public' => false]);
    $public = StudyPlan::factory()->create(['author_id' => $student->id, 'is_public' => true]);
    $clone = StudyPlan::factory()->create(['source_study_plan_id' => $private->id]);
    $item = StudyPlanItem::factory()->create(['study_plan_id' => $private->id]);
    $log = SystemEventLog::factory()->create(['actor_user_id' => $student->id, 'ip_address' => '192.168.1.50']);

    $this->actingAs($student)
        ->delete(route('identity.profile.destroy'), ['current_password' => 'ConfermaGdpr2026!'])
        ->assertRedirect(route('home'));

    expect(SystemEventLog::query()->findOrFail($log->id)->ip_address)->toBeNull()
        ->and(SystemEventLog::query()->whereNotNull('ip_address')->exists())->toBeFalse()
        ->and(StudyPlan::query()->whereKey($private->id)->exists())->toBeFalse()
        ->and(StudyPlanItem::query()->whereKey($item->id)->exists())->toBeFalse()
        ->and(StudyPlan::query()->findOrFail($public->id)->author_id)->toBeNull()
        ->and(StudyPlan::query()->findOrFail($clone->id)->source_study_plan_id)->toBeNull();
});

test('profile update rejects a username differing only in case, but not the own one', function (): void {
    User::factory()->create(['username' => 'dario.finto']);
    $student = User::factory()->create(['username' => 'mio_user']);

    $this->actingAs($student)
        ->patch(route('identity.profile.update'), ['name' => 'Mio Nome', 'username' => 'Dario.Finto'])
        ->assertSessionHasErrors(['username' => 'Questo username è già utilizzato da un altro utente.']);

    $this->actingAs($student)
        ->patch(route('identity.profile.update'), ['name' => 'Mio Nome', 'username' => 'Mio_User'])
        ->assertSessionHasNoErrors();
});

test('profile edits the full name as a single field', function (): void {
    $student = User::factory()->create(['name' => 'Maria Grazia De Test']);

    $this->actingAs($student)->get(route('identity.profile'))
        ->assertOk()
        ->assertSee('Nome e cognome')
        ->assertSee('value="Maria Grazia De Test"', false)
        ->assertDontSee('name="last"', false);

    $this->actingAs($student)
        ->patch(route('identity.profile.update'), ['name' => '  Maria Grazia De Prova  ', 'username' => $student->username])
        ->assertSessionHasNoErrors();

    expect($student->fresh()->name)->toBe('Maria Grazia De Prova');
});
