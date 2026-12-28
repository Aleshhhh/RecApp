<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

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

    $compulsory = Course::factory()->create(['degree_program_id' => $ownProgram->id, 'is_active' => true, 'year_of_study' => 2]);
    $elective = Course::factory()->create(['degree_program_id' => $otherProgram->id, 'is_active' => true]);
    $inactive = Course::factory()->inactive()->create(['degree_program_id' => $otherProgram->id]);

    $student = User::factory()->create();
    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $ownProgram->id,
    ])->academicYear()->create(['year_of_study' => 2]);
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

test('only courses of the own degree and current year of study are compulsory', function (): void {
    $program = DegreeProgram::factory()->create();
    $student = User::factory()->create();
    StudentProfile::factory()->create(['user_id' => $student->id, 'degree_program_id' => $program->id])
        ->academicYear()->create(['year_of_study' => 2]);

    $own = ['degree_program_id' => $program->id];
    $current = Course::factory()->create([...$own, 'year_of_study' => 2]);
    $otherYear = Course::factory()->create([...$own, 'year_of_study' => 1]);
    // Year override for this degree program wins over the course's own year.
    $movedToCurrent = Course::factory()->create([...$own, 'year_of_study' => 3]);
    DB::table('course_program_years')->insert(['course_id' => $movedToCurrent->id, 'degree_program_id' => $program->id, 'year_of_study' => 2]);
    $archived = Course::factory()->create([...$own, 'year_of_study' => 1]);
    CourseArchive::factory()->create(['course_id' => $archived->id]);

    foreach ([$current, $otherYear, $movedToCurrent, $archived] as $course) {
        CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'is_elective' => false]);
    }

    $this->actingAs($student);

    foreach ([$current, $movedToCurrent, $archived] as $course) {
        $this->get(route('materials.subject', $course))->assertDontSee('Disiscriviti');
        $this->deleteJson(route('materials.courses.unenroll', $course))->assertJsonValidationErrors('course');
    }

    $this->get(route('materials.subject', $otherYear))->assertSee('Disiscriviti');
    $this->get(route('materials.subjects'))
        ->assertSee('action="'.route('materials.courses.unenroll', $otherYear).'"', false)
        ->assertDontSee('action="'.route('materials.courses.unenroll', $current).'"', false);
    $this->deleteJson(route('materials.courses.unenroll', $otherYear))->assertOk();
});

test('the full catalogue is split into pages', function (): void {
    $program = DegreeProgram::factory()->create();
    foreach (range(1, 25) as $number) {
        Course::factory()->create([
            'degree_program_id' => $program->id,
            'code' => sprintf('ZZ%03d', $number),
            'name' => sprintf('Corso %03d', $number),
            'year_of_study' => 1,
            'semester' => 1,
        ]);
    }

    $this->actingAs(User::factory()->create())
        ->get(route('materials.subjects', ['scope' => 'all']))
        ->assertSee('ZZ024')->assertDontSee('ZZ025')->assertSee('scope=all&amp;page=2', false);
    $this->get(route('materials.subjects', ['scope' => 'all', 'page' => 2]))
        ->assertSee('ZZ025')->assertDontSee('ZZ024');
});

test('plan counter and plan list include only the plans the viewer can open', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    StudyPlan::factory()->create(['course_id' => $course->id, 'is_public' => true]);
    StudyPlan::factory()->create(['course_id' => $course->id, 'is_public' => false, 'author_id' => $student->id, 'title' => 'Il mio piano privato']);
    StudyPlan::factory()->create(['course_id' => $course->id, 'is_public' => false, 'title' => 'Piano privato di altri']);

    foreach ([[$student, 2], [User::factory()->admin()->create(), 3]] as [$viewer, $expected]) {
        $this->actingAs($viewer)->getJson(route('materials.subjects', ['scope' => 'all']))
            ->assertJsonPath('courses.0.study_plans_count', $expected);
        $this->actingAs($viewer)->getJson(route('materials.subject', $course))
            ->assertJsonPath('course.study_plans_count', $expected)
            ->assertJsonCount($expected, 'study_plans');
    }

    $this->actingAs($student)->get(route('materials.subject', ['course' => $course, 'tab' => 'plans']))
        ->assertSee('Il mio piano privato')
        ->assertSee('Privato, lo vedi solo tu')
        ->assertDontSee('Piano privato di altri');
});

test('course tabs lead to every material, plan and discussion, not only the latest ones', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    foreach (range(1, 16) as $number) {
        $data = ['course_id' => $course->id, 'title' => sprintf('Titolo %02d', $number), 'created_at' => now()->addMinutes($number)];
        Material::factory()->create($data);
        StudyPlan::factory()->create([...$data, 'is_public' => true]);
        Thread::factory()->create($data);
    }

    foreach (['materials', 'plans', 'community'] as $tab) {
        $url = route('materials.subject', ['course' => $course, 'tab' => $tab]);
        $this->actingAs($student)->get($url)->assertOk()->assertSee('Titolo 16')->assertDontSee('Titolo 01')->assertSee('page=2');
        $this->get($url.'?page=2')->assertOk()->assertSee('Titolo 01')->assertDontSee('Titolo 16');
    }
});
