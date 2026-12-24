<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login on course catalog and detail routes', function (): void {
    $course = Course::factory()->create();

    $this->get(route('materials.subjects'))->assertRedirect(route('identity.login'));
    $this->get(route('materials.subject', $course))->assertRedirect(route('identity.login'));
});

test('student browses catalog and filters by scope, degree program and search query', function (): void {
    $ownProgram = DegreeProgram::factory()->create(['code' => 'L8-INF', 'name' => 'Ingegneria Informatica']);
    $otherProgram = DegreeProgram::factory()->create(['code' => 'L8-ELE', 'name' => 'Ingegneria Elettronica']);

    $ownCourse = Course::factory()->create([
        'degree_program_id' => $ownProgram->id,
        'code' => 'INF-101',
        'name' => 'Algoritmi e Strutture Dati',
        'professor_name' => 'Prof. Rossi',
    ]);
    $electiveCourse = Course::factory()->create([
        'degree_program_id' => $otherProgram->id,
        'code' => 'ELE-201',
        'name' => 'Elettronica Digitale',
        'professor_name' => 'Prof. Bianchi',
    ]);

    $student = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $ownProgram->id,
    ]);
    CourseEnrollment::factory()->create([
        'user_id' => $student->id,
        'course_id' => $ownCourse->id,
        'is_elective' => false,
    ]);

    // Default enrolled scope shows only own enrolled course
    $this->actingAs($student)
        ->get(route('materials.subjects'))
        ->assertOk()
        ->assertSee($ownCourse->name)
        ->assertDontSee($electiveCourse->name);

    // All scope with degree program & search filters finds elective course
    $this->actingAs($student)
        ->getJson(route('materials.subjects', [
            'scope' => 'all',
            'degree_program' => $otherProgram->id,
            'q' => 'Bianchi',
        ]))
        ->assertOk()
        ->assertJsonCount(1, 'courses')
        ->assertJsonPath('courses.0.id', $electiveCourse->id);
});

test('student can enroll in external elective course (ADR-002), re-enroll idempotently, and unenroll only from electives', function (): void {
    $ownProgram = DegreeProgram::factory()->create();
    $otherProgram = DegreeProgram::factory()->create();

    $compulsory = Course::factory()->create(['degree_program_id' => $ownProgram->id, 'is_active' => true]);
    $elective = Course::factory()->create(['degree_program_id' => $otherProgram->id, 'is_active' => true]);
    $inactive = Course::factory()->inactive()->create(['degree_program_id' => $otherProgram->id]);

    $student = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $ownProgram->id,
    ]);
    CourseEnrollment::factory()->create([
        'user_id' => $student->id,
        'course_id' => $compulsory->id,
        'is_elective' => false,
    ]);

    // Inactive course enrollment rejected
    $this->actingAs($student)
        ->postJson(route('materials.courses.enroll', $inactive))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('course');

    // External elective course enrollment succeeds with is_elective = true
    $this->actingAs($student)
        ->postJson(route('materials.courses.enroll', $elective))
        ->assertCreated()
        ->assertJsonPath('is_elective', true)
        ->assertJsonPath('newly_enrolled', true);

    // Re-enrollment is idempotent
    $this->actingAs($student)
        ->postJson(route('materials.courses.enroll', $elective))
        ->assertOk()
        ->assertJsonPath('newly_enrolled', false);

    // Compulsory course cannot be dropped
    $this->actingAs($student)
        ->deleteJson(route('materials.courses.unenroll', $compulsory))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('course');

    // Elective course can be dropped cleanly
    $this->actingAs($student)
        ->deleteJson(route('materials.courses.unenroll', $elective))
        ->assertOk()
        ->assertJsonPath('unenrolled', true);

    expect(CourseEnrollment::query()->where('user_id', $student->id)->where('course_id', $elective->id)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->where('user_id', $student->id)->where('course_id', $compulsory->id)->exists())->toBeTrue();
});

test('unenrolled student does not see course materials or threads until enrolled', function (): void {
    $course = Course::factory()->create();
    $material = Material::factory()->create(['course_id' => $course->id, 'title' => 'Dispensa Riservata']);
    $plan = StudyPlan::factory()->create(['course_id' => $course->id, 'is_public' => true, 'title' => 'Piano Riservato']);
    $thread = Thread::factory()->create(['course_id' => $course->id, 'title' => 'Discussione Riservata']);

    $student = User::factory()->create();

    $this->actingAs($student)
        ->get(route('materials.subject', $course))
        ->assertOk()
        ->assertSee($course->name)
        ->assertSee('Iscriviti per accedere ai contenuti del corso')
        ->assertDontSee($material->title)
        ->assertDontSee($plan->title)
        ->assertDontSee($thread->title);

    $this->actingAs($student)
        ->post(route('materials.courses.enroll', $course))
        ->assertRedirect(route('materials.subject', $course));

    $this->actingAs($student)
        ->get(route('materials.subject', $course))
        ->assertOk()
        ->assertSee($material->title)
        ->assertSee($thread->title);

    $this->actingAs($student)
        ->get(route('materials.subject', ['course' => $course, 'tab' => 'plans']))
        ->assertOk()
        ->assertSee($plan->title);
});

test('non-numeric course route parameter returns 404 instead of PostgreSQL 500 error', function (): void {
    $student = User::factory()->create();

    $this->actingAs($student)
        ->get('/subjects/analisi')
        ->assertNotFound();
});
