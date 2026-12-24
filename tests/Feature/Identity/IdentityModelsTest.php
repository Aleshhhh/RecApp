<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user model casts role, flags, points, streaks and exposes role helpers and scopes', function (): void {
    $student = User::factory()->create([
        'total_points' => 120,
        'current_streak' => 5,
        'longest_streak' => 10,
        'last_login_date' => '2026-12-23',
    ]);

    $admin = User::factory()->admin()->create();
    $inactive = User::factory()->inactive()->create();

    $freshStudent = User::query()->findOrFail($student->id);

    expect($freshStudent->role)->toBe(UserRole::Student)
        ->and($freshStudent->isStudent())->toBeTrue()
        ->and($freshStudent->isAdmin())->toBeFalse()
        ->and($freshStudent->is_active)->toBeTrue()
        ->and($freshStudent->total_points)->toBe(120)
        ->and($freshStudent->current_streak)->toBe(5)
        ->and($freshStudent->longest_streak)->toBe(10)
        ->and($freshStudent->last_login_date)->toBeInstanceOf(CarbonImmutable::class);

    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->isStudent())->toBeFalse();

    expect(User::query()->active()->pluck('id')->all())
        ->toContain($student->id, $admin->id)
        ->not->toContain($inactive->id);

    expect(User::query()->students()->pluck('id')->all())
        ->toContain($student->id, $inactive->id)
        ->not->toContain($admin->id);
});

test('student profile has 1:1 relationship with user and cascades on user deletion', function (): void {
    $user = User::factory()->create();
    $program = DegreeProgram::factory()->create();
    $profile = StudentProfile::factory()->create([
        'user_id' => $user->id,
        'degree_program_id' => $program->id,
        'enrollment_year' => 2025,
    ]);

    $loadedUser = User::query()->with('studentProfile')->findOrFail($user->id);

    expect($loadedUser->studentProfile)->not->toBeNull()
        ->and($loadedUser->studentProfile?->id)->toBe($profile->id)
        ->and($loadedUser->studentProfile?->degree_program_id)->toBe($program->id);

    $user->delete();

    expect(StudentProfile::query()->whereKey($profile->id)->exists())->toBeFalse();
});

test('student profile enforces unique user_id constraint at database level', function (): void {
    $user = User::factory()->create();
    StudentProfile::factory()->create(['user_id' => $user->id]);

    expect(fn () => StudentProfile::factory()->create(['user_id' => $user->id]))
        ->toThrow(QueryException::class);
});

test('access logs record allowed and denied attempts and survive user deletion with null user_id', function (): void {
    $user = User::factory()->create();

    $allowedLog = AccessLog::factory()->allowed()->create([
        'user_id' => $user->id,
        'email' => $user->email,
    ]);

    $deniedUnknownLog = AccessLog::factory()->denied('Dominio non autorizzato')->create([
        'user_id' => null,
        'email' => 'estraneo@gmail.com',
    ]);

    expect($allowedLog->fresh()?->status)->toBe(AccessStatus::Allowed)
        ->and($deniedUnknownLog->fresh()?->status)->toBe(AccessStatus::Denied)
        ->and(AccessLog::query()->allowed()->count())->toBe(1)
        ->and(AccessLog::query()->denied()->count())->toBe(1);

    $user->delete();

    $persistedLog = AccessLog::query()->findOrFail($allowedLog->id);
    expect($persistedLog->user_id)->toBeNull()
        ->and($persistedLog->email)->toBe($user->email);
});

test('strict lazy loading prevents N+1 queries on Identity collections', function (): void {
    $users = User::factory()->count(2)->create();
    foreach ($users as $user) {
        StudentProfile::factory()->create(['user_id' => $user->id]);
    }

    $loadedUsers = User::query()->get();

    expect(fn () => $loadedUsers->first()?->studentProfile)
        ->toThrow(LazyLoadingViolationException::class);
});
