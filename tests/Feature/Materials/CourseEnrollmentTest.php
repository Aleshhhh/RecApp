<?php

declare(strict_types=1);

use App\Contracts\EnrollmentCheckerContract;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Materials\EnrollmentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('degree program and course expose relationships, casts, and active scopes', function (): void {
    $program = DegreeProgram::factory()->create(['duration_years' => 3]);
    $inactiveProgram = DegreeProgram::factory()->inactive()->create();

    $activeCourse = Course::factory()->create([
        'degree_program_id' => $program->id,
        'credits' => 9,
        'year_of_study' => 1,
        'semester' => 1,
    ]);
    $inactiveCourse = Course::factory()->inactive()->create([
        'degree_program_id' => $program->id,
    ]);

    expect(DegreeProgram::query()->active()->pluck('id')->all())
        ->toContain($program->id)
        ->not->toContain($inactiveProgram->id);

    expect(Course::query()->active()->forDegreeProgram($program->id)->pluck('id')->all())
        ->toBe([$activeCourse->id])
        ->not->toContain($inactiveCourse->id);

    $loaded = DegreeProgram::query()->with('courses')->findOrFail($program->id);

    expect($loaded->courses)->toHaveCount(2)
        ->and($loaded->duration_years)->toBe(3)
        ->and($activeCourse->fresh()?->credits)->toBe(9);
});

test('degree program cannot be deleted while courses reference it', function (): void {
    $program = DegreeProgram::factory()->create();
    Course::factory()->create(['degree_program_id' => $program->id]);

    expect(fn () => $program->delete())
        ->toThrow(QueryException::class);
});

test('course enrollment enforces unique user_id and course_id constraint and casts fields', function (): void {
    $user = User::factory()->create();
    $course = Course::factory()->create();

    $enrollment = CourseEnrollment::factory()->elective()->create([
        'user_id' => $user->id,
        'course_id' => $course->id,
    ]);

    $fresh = CourseEnrollment::query()->findOrFail($enrollment->id);

    expect($fresh->is_elective)->toBeTrue()
        ->and($fresh->enrolled_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and(CourseEnrollment::query()->electives()->count())->toBe(1);

    expect(fn () => CourseEnrollment::factory()->create([
        'user_id' => $user->id,
        'course_id' => $course->id,
    ]))->toThrow(QueryException::class);
});

test('course enrollments cascade delete when user or course is deleted', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $courseA = Course::factory()->create();
    $courseB = Course::factory()->create();

    $enrollmentA = CourseEnrollment::factory()->create(['user_id' => $userA->id, 'course_id' => $courseA->id]);
    $enrollmentB = CourseEnrollment::factory()->create(['user_id' => $userB->id, 'course_id' => $courseB->id]);

    $userA->delete();
    $courseB->delete();

    expect(CourseEnrollment::query()->whereKey($enrollmentA->id)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->whereKey($enrollmentB->id)->exists())->toBeFalse();
});

test('enrollment service checks membership, detects external electives, and enrolls idempotently', function (): void {
    $ownProgram = DegreeProgram::factory()->create();
    $otherProgram = DegreeProgram::factory()->create();

    $ownCourse = Course::factory()->create(['degree_program_id' => $ownProgram->id]);
    $externalCourse = Course::factory()->create(['degree_program_id' => $otherProgram->id]);

    $student = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $ownProgram->id,
    ]);

    $service = app(EnrollmentService::class);
    $checker = app(EnrollmentCheckerContract::class);

    $ownEnrollment = $service->enroll($student, $ownCourse);
    $externalEnrollment = $service->enroll($student, $externalCourse);
    $duplicateEnrollment = $service->enroll($student, $externalCourse);

    expect($ownEnrollment->is_elective)->toBeFalse()
        ->and($externalEnrollment->is_elective)->toBeTrue()
        ->and($duplicateEnrollment->id)->toBe($externalEnrollment->id)
        ->and($checker->isEnrolled($student->id, $ownCourse->id))->toBeTrue()
        ->and($checker->isEnrolled($student->id, $externalCourse->id))->toBeTrue()
        ->and($checker->enrolledCourseIds($student->id))->toBe([$ownCourse->id, $externalCourse->id]);

    expect($service->unenroll($student, $externalCourse))->toBeTrue()
        ->and($service->unenroll($student, $externalCourse))->toBeFalse()
        ->and($checker->isEnrolled($student->id, $externalCourse->id))->toBeFalse();
});

test('enrollment service enrolls user in all active courses of a degree program atomically', function (): void {
    $program = DegreeProgram::factory()->create();
    $activeA = Course::factory()->create(['degree_program_id' => $program->id]);
    $activeB = Course::factory()->create(['degree_program_id' => $program->id]);
    Course::factory()->inactive()->create(['degree_program_id' => $program->id]);

    $student = User::factory()->create();
    $service = app(EnrollmentService::class);

    $service->enroll($student, $activeA, false);

    $newlyCreated = $service->enrollInDegreeProgramCourses($student, $program);

    expect($newlyCreated)->toBe(1)
        ->and($service->enrolledCourseIds($student->id))->toBe([$activeA->id, $activeB->id]);
});

test('strict lazy loading prevents N+1 queries on course relations', function (): void {
    $program = DegreeProgram::factory()->create();
    Course::factory()->count(2)->create(['degree_program_id' => $program->id]);

    $courses = Course::query()->get();

    expect(fn () => $courses->first()?->degreeProgram)
        ->toThrow(LazyLoadingViolationException::class);
});
