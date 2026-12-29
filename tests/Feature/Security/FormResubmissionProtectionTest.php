<?php

declare(strict_types=1);

use App\Enums\QuestionType;
use App\Http\Middleware\ProtectFormResubmission;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\Thread;
use App\Models\User;
use App\Services\StudyPlans\StudyProgressService;
use Database\Seeders\SystemParameterSeeder;
use Dom\HTMLDocument;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

/**
 * The security token and the single-use code of a form of the page, as the browser would send them.
 *
 * @return array<string, string>
 */
function formCodes(TestResponse $page, string $action): array
{
    $form = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR)->querySelector("form[action=\"{$action}\"]");
    $codes = [];

    foreach (['_token', ProtectFormResubmission::NONCE_FIELD] as $name) {
        $codes[$name] = (string) $form?->querySelector("input[name={$name}]")?->getAttribute('value');
    }

    return $codes;
}

test('HTML pages with forms send strict no-store headers and inject a unique single-use _form_nonce per form', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $response = $this->actingAs($student)->get(route('community.create', ['course' => $course->id]));

    $response->assertOk();

    $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
    expect($cacheControl)
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate');
    expect($response->headers->get('Pragma'))->toBe('no-cache');

    $html = (string) $response->getContent();
    preg_match_all('/name="_form_nonce"\s+value="([a-f0-9]{32})"/', $html, $matches);

    expect($matches[1])->not->toBeEmpty()
        ->and(count($matches[1]))->toBe(count(array_unique($matches[1])));
});

test('submitting a form consumes its unique nonce, keeps CSRF token and session ID, and blocks back-button replay with 419', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    // 1. Load the create-thread page to get a real CSRF token and unique _form_nonce
    $page = $this->actingAs($student)->get(route('community.create', ['course' => $course->id]));
    $page->assertOk();

    $html = (string) $page->getContent();
    preg_match('/action="'.preg_quote(route('community.store'), '/').'".*?name="_token"\s+value="([^"]+)".*?name="_form_nonce"\s+value="([a-f0-9]{32})"/s', $html, $formMatch);

    expect($formMatch)->toHaveCount(3);
    $initialCsrf = $formMatch[1];
    $initialNonce = $formMatch[2];
    $initialSessionId = session()->getId();

    // 2. First submit succeeds and publishes exactly 1 thread
    $this->actingAs($student)
        ->withCookie(config()->string('session.cookie'), $initialSessionId)
        ->withMiddleware(ValidateCsrfToken::class)
        ->post(route('community.store'), [
            '_token' => $initialCsrf,
            ProtectFormResubmission::NONCE_FIELD => $initialNonce,
            'course_id' => $course->id,
            'title' => 'Domanda sui processi',
            'body' => 'Qual è la differenza tra processo e thread?',
        ])
        ->assertRedirect();

    // Changing them would refuse the forms open in other tabs, and leave the old session signed in after a logout.
    expect(Thread::query()->where('author_id', $student->id)->count())->toBe(1)
        ->and(session()->token())->toBe($initialCsrf)
        ->and(session()->getId())->toBe($initialSessionId);

    // 3. Replaying the exact same POST (browser Back + Confirm Form Resubmission) is blocked with 419
    $this->actingAs($student)
        ->withMiddleware(ValidateCsrfToken::class)
        ->post(route('community.store'), [
            '_token' => $initialCsrf,
            ProtectFormResubmission::NONCE_FIELD => $initialNonce,
            'course_id' => $course->id,
            'title' => 'Domanda sui processi',
            'body' => 'Qual è la differenza tra processo e thread?',
        ])
        ->assertStatus(419)
        ->assertSee('Reinvio modulo bloccato');

    // 4. Reusing the consumed _form_nonce with other words is STILL blocked with 419
    $this->actingAs($student)
        ->withMiddleware(ValidateCsrfToken::class)
        ->post(route('community.store'), [
            '_token' => session()->token(),
            ProtectFormResubmission::NONCE_FIELD => $initialNonce,
            'course_id' => $course->id,
            'title' => 'Domanda duplicata',
            'body' => 'Non deve essere pubblicata due volte.',
        ])
        ->assertStatus(419)
        ->assertSee('Reinvio modulo bloccato');

    // 5. Even stripping _form_nonce is blocked with 419
    $this->actingAs($student)
        ->withMiddleware(ValidateCsrfToken::class)
        ->post(route('community.store'), [
            '_token' => $initialCsrf,
            'course_id' => $course->id,
            'title' => 'Domanda senza codice',
            'body' => 'Non deve essere pubblicata.',
        ])
        ->assertStatus(419);

    // Still only 1 thread exists — zero duplicate posts or duplicate points
    expect(Thread::query()->where('author_id', $student->id)->count())->toBe(1);
});

test('forged or malformed _form_nonce is rejected with 419', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $this->actingAs($student)
        ->post(route('community.store'), [
            ProtectFormResubmission::NONCE_FIELD => '00000000000000000000000000000000',
            'course_id' => $course->id,
            'title' => 'Tentativo illecito',
            'body' => 'Questo invio deve essere bloccato.',
        ])
        ->assertStatus(419)
        ->assertSee('Reinvio modulo bloccato');

    expect(Thread::query()->count())->toBe(0);
});

test('a form open in one tab still works after a form of another tab is sent', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $this->actingAs($student);

    $firstTab = formCodes($this->get(route('community.create', ['course' => $course->id])), route('community.store'));
    $secondTab = formCodes($this->get(route('community.create', ['course' => $course->id])), route('community.store'));

    foreach ([$secondTab, $firstTab] as $codes) {
        $this->post(route('community.store'), [
            ...$codes,
            'course_id' => $course->id,
            'title' => 'Domanda sui processi',
            'body' => 'Qual è la differenza tra processo e thread?',
        ])->assertRedirect();
    }

    expect(Thread::query()->where('author_id', $student->id)->count())->toBe(2);
});

test('a quiz with as many questions as the editor allows is accepted at the first try', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    $item = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item->id]);
    $answers = [];

    // Every question brings its own form to report a mistake.
    foreach (range(1, 50) as $position) {
        $question = Question::factory()->withOptions(['Sì', 'No'], 'Sì')->create(['quiz_id' => $quiz->id, 'position' => $position, 'type' => QuestionType::MultipleChoice]);
        $answers[$question->id] = 'Sì';
    }

    app(StudyProgressService::class)->completeItem($student, $plan, $item);

    $submit = route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]);
    $page = $this->actingAs($student)->get(route('study-plans.show', $plan))->assertOk();

    $this->post($submit, [...formCodes($page, $submit), 'answers' => $answers])->assertRedirect();

    expect(QuizAttempt::query()->where('user_id', $student->id)->count())->toBe(1);
});

test('the page after a form says which one arrived, so the browser forgets the text it was keeping', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $discussion = ['course_id' => $course->id, 'title' => 'Dubbio sulle code', 'body' => 'Come si calcola il costo?'];
    $arrived = 'data-taken="'.route('community.store').'"';

    $this->actingAs($student)->get(route('community.create'))
        ->assertSee('data-user="'.$student->id.'"', false)
        ->assertDontSee('data-taken', false);

    // Refused: the browser must keep the text, and the error page says that it is still there.
    $this->post(route('community.store'), $discussion + ['_form_nonce' => 'forged'])->assertStatus(419)
        ->assertDontSee('data-taken', false)
        ->assertSee('riapri la pagina e lo ritrovi nel modulo');

    $this->post(route('community.store'), $discussion)->assertRedirect();
    $this->get(route('community.show', Thread::query()->sole()))->assertSee($arrived, false);
    $this->get(route('community.create'))->assertDontSee('data-taken', false);
});

test('the login says that an unsent text is safe only if the browser finds one', function (): void {
    $this->get(route('identity.login'))->assertOk()
        ->assertSee('data-draft-waiting="data-draft-waiting" hidden="hidden"', false);
});
