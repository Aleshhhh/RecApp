<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('theme and sidebar preferences are already in the page the server sends', function (): void {
    $this->get(route('identity.login'))->assertSee('<html lang="it">', false);
    $this->withUnencryptedCookies(['recapp_theme' => 'dark'])
        ->get(route('identity.login'))->assertSee('<html lang="it" data-theme="dark">', false);

    $this->actingAs(User::factory()->create())
        ->withUnencryptedCookies(['recapp_theme' => 'dark', 'recapp_compact' => '1'])
        ->get(route('dashboard'))->assertSee('<html lang="it" data-theme="dark" data-compact>', false);
    $this->withUnencryptedCookies(['recapp_theme' => 'light', 'recapp_compact' => '0'])
        ->get(route('dashboard'))->assertSee('<html lang="it">', false);
});

test('error pages are Italian, keep our own reasons and offer a way out', function (): void {
    $course = Course::factory()->create();
    $thread = Thread::factory()->create(['course_id' => $course->id]);
    $student = User::factory()->create();

    // Guest
    $this->get('/pagina-inesistente')->assertNotFound()
        ->assertSee('Pagina non trovata')->assertSee('Vai alla pagina iniziale')->assertDontSee('Menu studente');

    $this->actingAs($student);

    // Denied by a policy: the framework's English message must not show.
    $this->from(route('community.index'))->get(route('community.show', $thread))->assertForbidden()
        ->assertSee('Accesso non consentito')
        ->assertSee('Il tuo account non può aprire questa pagina')
        ->assertDontSee('unauthorized')
        ->assertSee('Vai alla dashboard')
        ->assertSee('href="'.route('community.index').'"', false);

    // Denied by our own abort(): its reason shows.
    $this->get(route('community.index', ['course' => $course->id]))->assertForbidden()
        ->assertSee('Non sei iscritto al corso selezionato.');

    // A missing record must not reveal class names.
    $this->get(route('community.show', 999999))->assertNotFound()
        ->assertSee('Pagina non trovata')->assertDontSee('App\\Models');

    $this->get(route('upload-too-large'))->assertStatus(413)->assertSee('File troppo grande');
});

test('too many attempts says when to try again', function (string $limit, string $wait): void {
    Route::get('/limited', static fn (): string => 'ok')->middleware(['web', "throttle:{$limit}"]);

    $this->get('/limited')->assertOk();
    $this->get('/limited')->assertTooManyRequests()->assertSee('Troppi tentativi')->assertSee($wait);
})->with([
    ['1,1', 'Riprova tra un minuto.'],
    ['1,30', 'Riprova tra 30 minuti.'],
]);

test('server errors render without asking the database who is signed in', function (): void {
    config(['app.debug' => false]);
    Route::get('/broken', static fn () => throw new RuntimeException('secret detail'))->middleware('web');

    $this->actingAs(User::factory()->create())->get('/broken')->assertInternalServerError()
        ->assertSee('Qualcosa non ha funzionato')
        ->assertDontSee('secret detail')
        ->assertDontSee('Menu studente');
});

test('the plans page lists every plan the student can open, the studied ones first', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $studied = StudyPlan::factory()->create(['course_id' => $course->id, 'title' => 'Iniziato da tempo', 'created_at' => now()->subMonth()]);
    StudyPlanProgress::factory()->create(['study_plan_id' => $studied->id, 'user_id' => $student->id, 'completion_percentage' => 40.0, 'completed_at' => null]);
    StudyPlan::factory()->create(['course_id' => $course->id, 'title' => 'Appena pubblicato']);
    StudyPlan::factory()->create(['course_id' => $course->id, 'author_id' => $student->id, 'is_public' => false, 'title' => 'Mio e privato']);
    StudyPlan::factory()->create(['course_id' => $course->id, 'is_public' => false, 'title' => 'Privato di altri']);
    StudyPlan::factory()->create(['title' => 'Di un corso non seguito']);

    $this->get(route('study-plans.index'))->assertRedirect(route('identity.login'));

    $this->actingAs($student)->get(route('study-plans.index'))->assertOk()
        ->assertSeeInOrder(['Iniziato da tempo', '40%', 'Continua'])
        ->assertSeeInOrder(['Iniziato da tempo', 'Appena pubblicato'])
        ->assertSee('Mio e privato')
        ->assertDontSee('Privato di altri')
        ->assertDontSee('Di un corso non seguito');
});
