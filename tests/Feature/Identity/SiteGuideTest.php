<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('completing registration flashes start_site_tutorial and activates tutorial autostart on dashboard', function (): void {
    Mail::fake();

    $program = DegreeProgram::factory()->create([
        'name' => 'Ingegneria Informatica',
        'code' => 'L-8-TUT',
        'is_active' => true,
    ]);

    Course::factory()->create([
        'degree_program_id' => $program->id,
        'name' => 'Analisi Matematica I',
        'code' => 'TUT-101',
        'year_of_study' => 1,
    ]);

    $this->post(route('identity.register.submit'), [
        'first' => 'Elena',
        'last' => 'Rinaldi',
        'username' => 'elena_rinaldi_tut',
        'email' => 'e.rinaldi@studenti.poliba.it',
        'password' => 'Sicura123!',
        'password_confirmation' => 'Sicura123!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
        'website' => '',
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $response = $this->get($verificationUrl);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('start_site_tutorial', true);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-onboarding', false)
        ->assertSee('data-tutorial-autostart="1"', false)
        ->assertSee('startTutorial: true', false)
        ->assertSee('data-tutorial-dock', false)
        ->assertSee('Tutorial guidato RecApp')
        ->assertSee('Termina tutorial');
});

test('regular authenticated visit does not autostart tutorial and renders manual restart controls without demo copy', function (): void {
    $student = User::factory()->create([
        'role' => UserRole::Student,
    ]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-onboarding', false)
        ->assertSee('data-guide-user-id="'.$student->id.'"', false)
        ->assertSee('data-guide-is-admin="0"', false)
        ->assertSee('data-tutorial-autostart="0"', false)
        ->assertSee('startTutorial: false', false)
        ->assertSee('recappSiteGuide(', false)
        ->assertSee('startFullTutorial()', false)
        ->assertSee('Guida di questa pagina')
        ->assertDontSee('Ricomincia le missioni')
        ->assertDontSee('RECAPP è una demo locale');
});

test('subjects page exposes real enrolled course attributes for the tutorial course picker', function (): void {
    $program = DegreeProgram::factory()->create();
    $course = Course::factory()->create([
        'degree_program_id' => $program->id,
        'name' => 'Fondamenti di Informatica',
        'code' => 'INF-101',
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
        ->get(route('materials.subjects'))
        ->assertOk()
        ->assertSee('data-tutorial-course-id="'.$course->id.'"', false)
        ->assertSee('data-tutorial-course-name="Fondamenti di Informatica (INF-101)"', false)
        ->assertSee('data-tutorial-course-enrolled="1"', false);
});

test('admin users receive admin flag in tutorial metadata', function (): void {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-guide-user-id="'.$admin->id.'"', false)
        ->assertSee('data-guide-is-admin="1"', false);
});

test('guest pages do not render authenticated interactive tutorial or dock', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('data-onboarding', false)
        ->assertDontSee('data-tutorial-dock', false)
        ->assertDontSee('recappSiteGuide(', false);

    $this->get(route('identity.login'))
        ->assertOk()
        ->assertDontSee('data-onboarding', false)
        ->assertDontSee('data-tutorial-dock', false)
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
