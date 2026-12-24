<?php

declare(strict_types=1);

use App\Enums\ThreadStatus;
use App\Models\Course;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\Thread;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('creates thread and reply with casts, relations, and optional stored file attachments', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $responder = User::factory()->create();
    $threadFile = StoredFile::factory()->create(['uploader_id' => $author->id]);
    $replyFile = StoredFile::factory()->create(['uploader_id' => $responder->id]);

    $thread = Thread::factory()->withTags(['algoritmi', 'complessità'])->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'stored_file_id' => $threadFile->id,
        'views_count' => 12,
    ]);

    $reply = Reply::factory()->correct()->create([
        'thread_id' => $thread->id,
        'author_id' => $responder->id,
        'stored_file_id' => $replyFile->id,
    ]);

    $freshThread = Thread::query()
        ->with(['course', 'author', 'storedFile', 'tags', 'correctReply', 'replies.author', 'replies.storedFile'])
        ->findOrFail($thread->id);

    expect($freshThread->status)->toBe(ThreadStatus::Open)
        ->and($freshThread->isOpen())->toBeTrue()
        ->and($freshThread->isClosed())->toBeFalse()
        ->and($freshThread->tagNames())->toBe(['algoritmi', 'complessità'])
        ->and($freshThread->views_count)->toBe(12)
        ->and($freshThread->created_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($freshThread->course?->id)->toBe($course->id)
        ->and($freshThread->author?->id)->toBe($author->id)
        ->and($freshThread->storedFile?->id)->toBe($threadFile->id)
        ->and($freshThread->correctReply?->id)->toBe($reply->id)
        ->and($freshThread->replies)->toHaveCount(1);

    $freshReply = $freshThread->replies->first();
    expect($freshReply)->not->toBeNull()
        ->and($freshReply?->isCorrect())->toBeTrue()
        ->and($freshReply?->marked_correct_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($freshReply?->author?->id)->toBe($responder->id)
        ->and($freshReply?->storedFile?->id)->toBe($replyFile->id);
});

test('orders thread replies with pinned correct reply first and then chronologically', function (): void {
    $thread = Thread::factory()->create();

    $oldestReply = Reply::factory()->create([
        'thread_id' => $thread->id,
        'created_at' => now()->subHours(3),
    ]);
    $middleReply = Reply::factory()->create([
        'thread_id' => $thread->id,
        'created_at' => now()->subHours(2),
    ]);
    $correctLatestReply = Reply::factory()->correct()->create([
        'thread_id' => $thread->id,
        'created_at' => now()->subHour(),
    ]);

    $freshThread = Thread::query()->with('replies')->findOrFail($thread->id);
    $orderedIds = $freshThread->replies->pluck('id')->all();

    expect($orderedIds)->toBe([
        $correctLatestReply->id,
        $oldestReply->id,
        $middleReply->id,
    ]);
});

test('filters threads and replies using domain scopes', function (): void {
    $courseA = Course::factory()->create();
    $courseB = Course::factory()->create();

    $openUnresolvedA = Thread::factory()->create(['course_id' => $courseA->id]);
    $openResolvedA = Thread::factory()->create(['course_id' => $courseA->id]);
    $closedA = Thread::factory()->closed()->create(['course_id' => $courseA->id]);
    $openUnresolvedB = Thread::factory()->create(['course_id' => $courseB->id]);

    $wrongReply = Reply::factory()->create(['thread_id' => $openUnresolvedA->id, 'is_correct' => false]);
    $correctReply = Reply::factory()->correct()->create(['thread_id' => $openResolvedA->id]);

    expect(Thread::query()->open()->pluck('id')->all())
        ->toContain($openUnresolvedA->id, $openResolvedA->id, $openUnresolvedB->id)
        ->not->toContain($closedA->id)
        ->and(Thread::query()->closed()->pluck('id')->all())->toBe([$closedA->id])
        ->and(Thread::query()->forCourse($courseA->id)->count())->toBe(3)
        ->and(Thread::query()->forCourse($courseA->id)->unresolved()->pluck('id')->all())->toBe([$openUnresolvedA->id])
        ->and(Reply::query()->correct()->pluck('id')->all())->toBe([$correctReply->id])
        ->and(Reply::query()->correct()->pluck('id')->all())->not->toContain($wrongReply->id);
});

test('cascades deletion from course and thread while preserving Q&A content with null author on GDPR user deletion', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $responder = User::factory()->create();

    $thread = Thread::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
    ]);
    $reply = Reply::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => $responder->id,
    ]);

    $author->delete();
    $responder->delete();

    $freshThread = Thread::query()->find($thread->id);
    $freshReply = Reply::query()->find($reply->id);

    expect($freshThread)->not->toBeNull()
        ->and($freshThread?->author_id)->toBeNull()
        ->and($freshReply)->not->toBeNull()
        ->and($freshReply?->author_id)->toBeNull();

    $course->delete();

    expect(Thread::query()->find($thread->id))->toBeNull()
        ->and(Reply::query()->find($reply->id))->toBeNull();
});
