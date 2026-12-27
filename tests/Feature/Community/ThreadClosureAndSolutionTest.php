<?php

declare(strict_types=1);

use App\Enums\ThreadStatus;
use App\Events\ReplyMarkedCorrect;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Reply;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

test('thread author marks peer reply as correct, pins it first, removes from unresolved, and dispatches ReplyMarkedCorrect once', function (): void {
    Event::fake([ReplyMarkedCorrect::class]);

    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $thread = Thread::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);
    $firstReply = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $peer->id, 'created_at' => now()->subMinutes(10)]);
    $solutionReply = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $peer->id, 'created_at' => now()->subMinutes(5)]);

    $this->actingAs($author)
        ->patch(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $solutionReply]))
        ->assertRedirect(route('community.show', $thread))
        ->assertSessionHas('success');

    $freshThread = Thread::query()->with('replies')->findOrFail($thread->id);
    expect($freshThread->replies->pluck('id')->all())->toBe([$solutionReply->id, $firstReply->id])
        ->and(Thread::query()->forCourse($course->id)->unresolved()->exists())->toBeFalse();

    Event::assertDispatchedTimes(ReplyMarkedCorrect::class, 1);
    Event::assertDispatched(ReplyMarkedCorrect::class, static fn (ReplyMarkedCorrect $e): bool => $e->replyId === $solutionReply->id && $e->replyAuthorId === $peer->id && $e->threadAuthorId === $author->id);

    // Re-marking the same reply is idempotent (no duplicate event)
    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $solutionReply]))
        ->assertOk()
        ->assertJsonPath('newly_marked', false);

    Event::assertDispatchedTimes(ReplyMarkedCorrect::class, 1);

    // Switching solution unpins the previous reply and pins the new one
    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $firstReply]))
        ->assertOk()
        ->assertJsonPath('newly_marked', true);

    expect($solutionReply->refresh()->is_correct)->toBeFalse()
        ->and($firstReply->refresh()->is_correct)->toBeTrue();

    Event::assertDispatchedTimes(ReplyMarkedCorrect::class, 2);
});

test('author cannot mark own reply as correct and non-author peer receives 403 on close and markCorrect', function (): void {
    Event::fake([ReplyMarkedCorrect::class]);

    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $thread = Thread::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);
    $ownReply = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $author->id]);
    $peerReply = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $peer->id]);

    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $ownReply]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reply');

    $this->actingAs($peer)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $peerReply]))
        ->assertForbidden();

    $this->actingAs($peer)
        ->patchJson(route('community.close', $thread))
        ->assertForbidden();

    Event::assertNotDispatched(ReplyMarkedCorrect::class);
});

test('admin can close a thread but cannot mark a solution on a peer thread', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $thread = Thread::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);
    $reply = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $peer->id]);

    $this->actingAs($admin)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patchJson(route('community.close', $thread))
        ->assertOk()
        ->assertJsonPath('status', ThreadStatus::Closed->value);

    // Closed thread rejects replies, and re-closing, but the author can still choose a solution
    $this->actingAs($author)
        ->postJson(route('community.reply', $thread), ['body' => 'Nuova risposta negata'])
        ->assertForbidden();

    $this->actingAs($author)
        ->patchJson(route('community.close', $thread))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('thread');

    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]))
        ->assertOk(); // no solution yet: the author may still choose one
});

test('marking solution with close_thread true atomically pins reply and closes thread', function (): void {
    Event::fake([ReplyMarkedCorrect::class]);

    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $thread = Thread::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);
    $reply = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $peer->id]);

    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]), [
            'close_thread' => true,
        ])
        ->assertOk()
        ->assertJsonPath('is_correct', true)
        ->assertJsonPath('status', ThreadStatus::Closed->value)
        ->assertJsonPath('newly_marked', true);

    expect($thread->refresh()->isClosed())->toBeTrue()
        ->and($reply->refresh()->isCorrect())->toBeTrue();

    Event::assertDispatchedTimes(ReplyMarkedCorrect::class, 1);
});

test('a closed thread without a solution accepts one from its author, which is then final', function (): void {
    Event::fake([ReplyMarkedCorrect::class]);

    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    $thread = Thread::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'status' => ThreadStatus::Closed,
        'closed_at' => now()->subDay(),
    ]);
    $first = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $peer->id]);
    $second = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $peer->id]);
    $closedAt = $thread->refresh()->closed_at;

    $this->actingAs($author)->get(route('community.show', $thread))
        ->assertOk()
        ->assertSee('Segna come soluzione')
        ->assertDontSee('Segna soluzione e chiudi');

    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $first]), ['close_thread' => true])
        ->assertOk()
        ->assertJsonPath('newly_marked', true);

    expect($thread->refresh()->closed_at?->toIso8601String())->toBe($closedAt?->toIso8601String());

    $this->actingAs($author)
        ->patchJson(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $second]))
        ->assertForbidden();
    $this->actingAs($author)->get(route('community.show', $thread))
        ->assertSeeInOrder(['Risolta', 'Chiusa'])
        ->assertDontSee('Segna come soluzione');

    Event::assertDispatchedTimes(ReplyMarkedCorrect::class, 1);
});

test('choosing a solution says the thread was closed only when that is what closed it', function (ThreadStatus $status, string $message): void {
    $thread = Thread::factory()->create(['status' => $status]);
    $reply = Reply::factory()->create(['thread_id' => $thread->id]);
    CourseEnrollment::factory()->create(['user_id' => $thread->author_id, 'course_id' => $thread->course_id]);

    $this->actingAs(User::query()->findOrFail($thread->author_id))
        ->patch(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]), ['close_thread' => true])
        ->assertSessionHas('success', $message);
})->with([
    'open' => [ThreadStatus::Open, 'Risposta segnata come soluzione! Discussione chiusa.'],
    'already closed' => [ThreadStatus::Closed, 'Risposta segnata come soluzione!'],
]);
