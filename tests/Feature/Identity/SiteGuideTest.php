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

test('the guided tour starts by itself once, right after the registration', function (): void {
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
        ->assertSee('data-tour-layer', false)
        ->assertSee('data-autostart', false);

    // Only the first time: the page loaded again must not start it from the beginning.
    $this->get(route('dashboard'))->assertOk()->assertDontSee('data-autostart', false);
});

/**
 * @return list<array{id: string, target: string, on?: list<string>, opener?: string, opened?: bool, title: string, text: string, action: string, missing?: string}>
 */
function tourSteps(): array
{
    return json_decode((string) file_get_contents(resource_path('data/tour.json')), true, flags: JSON_THROW_ON_ERROR);
}

function studentOfCourse(): array
{
    $course = Course::factory()->create(['degree_program_id' => DegreeProgram::factory()->create()->id]);
    $student = User::factory()->create(['role' => UserRole::Student]);
    CourseEnrollment::query()->create(['user_id' => $student->id, 'course_id' => $course->id, 'is_elective' => false]);

    return [$student, $course];
}

test('a normal visit does not start the tour, and the guide offers it and explains the page', function (): void {
    [$student] = studentOfCourse();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-tour-layer', false)
        ->assertSee('data-page="dashboard"', false)
        ->assertSee('data-user="'.$student->id.'"', false)
        ->assertDontSee('data-autostart', false)
        ->assertSee('$store.tour.begin()', false)
        ->assertSee('In questa pagina: Dashboard');
});

test('every step of the tour finds what it points at, in every page it is made for', function (): void {
    [$student, $course] = studentOfCourse();
    $this->actingAs($student);

    $open = function (string $page) use ($course): string {
        [$route, $tab] = [...explode('/', $page), null];
        $html = (string) $this->get($route === 'materials.subject' ? route($route, ['course' => $course, 'tab' => $tab]) : route($route))->assertOk()->getContent();
        expect($html)->toContain('data-page="'.$page.'"');

        return $html;
    };

    foreach (tourSteps() as $step) {
        // Without "on" the step belongs to every page: the menus are the same everywhere.
        foreach ($step['on'] ?? ['dashboard'] as $page) {
            $html = $open($page);

            foreach (array_filter([$step['target'], $step['opener'] ?? null]) as $name) {
                expect($html)->toContain('data-tour="'.$name.'"');
            }
        }
    }
});

test('the steps are different from each other and each one says what to press', function (): void {
    $steps = collect(tourSteps());

    expect($steps->pluck('id')->duplicates()->all())->toBe([])
        ->and($steps->first())->not->toHaveKey('on') // It starts from any page.
        ->and($steps->last())->not->toHaveKey('on') // What cannot be done always has a step to go on to.
        ->and($steps->every(static fn (array $step): bool => $step['title'] !== '' && $step['text'] !== '' && $step['action'] !== ''))->toBeTrue();
});

test('guest pages have no tour', function (string $route): void {
    $this->get(route($route))
        ->assertOk()
        ->assertDontSee('data-tour-layer', false)
        ->assertDontSee('$store.tour', false);
})->with(['home', 'identity.login']);

test('study plan editor renders contextual plan guide when student is enrolled in a course', function (): void {
    [$student] = studentOfCourse();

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
