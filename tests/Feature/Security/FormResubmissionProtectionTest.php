<?php

declare(strict_types=1);

use App\Http\Middleware\ProtectFormResubmission;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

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

test('submitting a form consumes its unique nonce, rotates CSRF token and session ID, and blocks back-button replay with 419', function (): void {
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
        ->withMiddleware(ValidateCsrfToken::class)
        ->post(route('community.store'), [
            '_token' => $initialCsrf,
            ProtectFormResubmission::NONCE_FIELD => $initialNonce,
            'course_id' => $course->id,
            'title' => 'Domanda sui processi',
            'body' => 'Qual è la differenza tra processo e thread?',
        ])
        ->assertRedirect();

    expect(Thread::query()->where('author_id', $student->id)->count())->toBe(1)
        ->and(session()->token())->not->toBe($initialCsrf)
        ->and(session()->getId())->not->toBe($initialSessionId);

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

    // 4. Even with the NEW CSRF token, reusing the consumed _form_nonce is STILL blocked with 419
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

    // 5. Even stripping _form_nonce and replaying the old CSRF token is blocked with 419
    $this->actingAs($student)
        ->withMiddleware(ValidateCsrfToken::class)
        ->post(route('community.store'), [
            '_token' => $initialCsrf,
            'course_id' => $course->id,
            'title' => 'Domanda con vecchio CSRF',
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
