<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated layout renders per-user interactive site guide and reset controls without demo data', function (): void {
    $student = User::factory()->create([
        'role' => UserRole::Student,
    ]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-onboarding', false)
        ->assertSee('data-guide-user-id="'.$student->id.'"', false)
        ->assertSee('data-guide-is-admin="0"', false)
        ->assertSee('recappSiteGuide(', false)
        ->assertSee('Guida interattiva RecApp')
        ->assertSee('Disattiva avvisi automatici')
        ->assertSee('Guida di questa pagina')
        ->assertSee('Riavvia la guida')
        ->assertDontSee('Ricomincia le missioni')
        ->assertDontSee('RECAPP è una demo locale');
});

test('admin users receive admin flag in interactive site guide metadata', function (): void {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-guide-user-id="'.$admin->id.'"', false)
        ->assertSee('data-guide-is-admin="1"', false);
});

test('guest pages do not render authenticated interactive onboarding dialog', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('data-onboarding', false)
        ->assertDontSee('recappSiteGuide(', false);

    $this->get(route('identity.login'))
        ->assertOk()
        ->assertDontSee('data-onboarding', false)
        ->assertDontSee('recappSiteGuide(', false);
});

test('study plan editor renders contextual plan guide when student is enrolled in a course', function (): void {
    $program = DegreeProgram::factory()->create();
    $course = Course::factory()->create([
        'degree_program_id' => $program->id,
    ]);
    $student = User::factory()->create([
        'role' => UserRole::Student,
    ]);

    CourseEnrollment::query()->create([
        'user_id' => $student->id,
        'course_id' => $course->id,
        'is_elective' => false,
    ]);

    $this->actingAs($student)
        ->get(route('study-plans.create'))
        ->assertOk()
        ->assertSee('data-plan-guide', false)
        ->assertSee('Guida alla creazione')
        ->assertSee('Nascondi guida')
        ->assertSee('1. Corso e titolo')
        ->assertSee('2. Materiali')
        ->assertSee('3. Quiz (opz.)')
        ->assertSee('4. Salva piano');
});
