<?php

declare(strict_types=1);

use App\Events\ReplyCreated;
use App\Events\ThreadCreated;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Reply;
use App\Models\Tag;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeCommunityTempFile(string $clientName, string $bytes, string $mime): UploadedFile
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'recapp_comm_');
    expect($tmpPath)->not->toBeFalse();
    file_put_contents((string) $tmpPath, $bytes);

    return new UploadedFile((string) $tmpPath, $clientName, $mime, null, true);
}

test('guests are redirected to login on community routes', function (): void {
    $thread = Thread::factory()->create();

    $this->get(route('community.index'))->assertRedirect(route('identity.login'));
    $this->get(route('community.create'))->assertRedirect(route('identity.login'));
    $this->get(route('community.show', $thread))->assertRedirect(route('identity.login'));
});

test('unenrolled student receives 403 when creating, viewing, replying, or downloading thread attachments', function (): void {
    Storage::fake('s3');
    $course = Course::factory()->create();
    $outsider = User::factory()->create();
    $thread = Thread::factory()->withAttachment()->create(['course_id' => $course->id]);
    $reply = Reply::factory()->withAttachment()->create(['thread_id' => $thread->id]);

    $this->actingAs($outsider)
        ->post(route('community.store'), [
            'course_id' => $course->id,
            'title' => 'Tentativo non autorizzato',
            'body' => 'Corpo della discussione di test.',
        ])
        ->assertForbidden();

    $this->actingAs($outsider)->get(route('community.show', $thread))->assertForbidden();
    $this->actingAs($outsider)->post(route('community.reply', $thread), ['body' => 'Risposta negata'])->assertForbidden();
    $this->actingAs($outsider)->get(route('community.threads.attachment', $thread))->assertForbidden();
    $this->actingAs($outsider)->get(route('community.replies.attachment', ['thread' => $thread, 'reply' => $reply]))->assertForbidden();
});

test('enrolled student creates thread and reply with valid PDF attachments and downloads presigned URLs', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration, array $options): string => sprintf(
            'https://silo.local/recapp/%s?expires=%d&X-Amz-Signature=sig&saved-as=%s',
            ltrim($path, '/'),
            $expiration->getTimestamp(),
            $options['ResponseContentDisposition'] ?? '',
        ),
    );
    Event::fake([ThreadCreated::class, ReplyCreated::class]);

    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $pdf = makeCommunityTempFile('esercizio.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF", 'application/pdf');

    $threadResponse = $this->actingAs($author)->post(route('community.store'), [
        'course_id' => $course->id,
        'title' => 'Dubbio sugli alberi AVL',
        'body' => 'Come si bilancia una rotazione doppia sinistra-destra?',
        'tags' => 'algoritmi, alberi, algoritmi, esame',
        'attachment' => $pdf,
    ]);

    /** @var Thread $thread */
    $thread = Thread::query()->with(['storedFile', 'tags'])->where('title', 'Dubbio sugli alberi AVL')->firstOrFail();

    $threadResponse->assertRedirect(route('community.show', $thread))
        ->assertSessionHas('success')
        ->assertSessionMissing('warning');

    expect($thread->stored_file_id)->not->toBeNull()
        ->and($thread->tagNames())->toBe(['alberi', 'algoritmi', 'esame'])
        ->and(Storage::disk('s3')->exists($thread->storedFile->storage_path ?? ''))->toBeTrue();

    Event::assertDispatched(ThreadCreated::class, static fn (ThreadCreated $e): bool => $e->threadId === $thread->id && $e->authorId === $author->id);

    $this->actingAs($peer)
        ->getJson(route('community.threads.attachment', $thread))
        ->assertOk()
        ->assertJsonPath('url', static fn (string $url): bool => str_contains($url, 'attachment; filename=esercizio.pdf'));

    $replyPdf = makeCommunityTempFile('schema.pdf', "%PDF-1.4\n%%EOF", 'application/pdf');

    $this->actingAs($peer)->post(route('community.reply', $thread), [
        'body' => 'Prima ruoti a sinistra il figlio sinistro, poi a destra la radice.',
        'attachment' => $replyPdf,
    ])->assertRedirect(route('community.show', $thread));

    $reply = Reply::query()->with('storedFile')->where('thread_id', $thread->id)->firstOrFail();
    expect($reply->stored_file_id)->not->toBeNull();

    Event::assertDispatched(ReplyCreated::class, static fn (ReplyCreated $e): bool => $e->replyId === $reply->id && $e->authorId === $peer->id && $e->threadAuthorId === $author->id);

    $this->actingAs($author)
        ->getJson(route('community.replies.attachment', ['thread' => $thread, 'reply' => $reply]))
        ->assertOk()
        ->assertJsonPath('url', static fn (string $url): bool => str_contains($url, 'attachment; filename=schema.pdf'));

    $this->actingAs($peer)
        ->get(route('community.show', $thread))
        ->assertOk()
        ->assertSee('Dubbio sugli alberi AVL')
        ->assertSee('esercizio.pdf')
        ->assertSee('schema.pdf');
});

test('invalid attachment error is isolated while thread and reply are still saved and events dispatched', function (): void {
    Storage::fake('s3');
    Event::fake([ThreadCreated::class, ReplyCreated::class]);

    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $spoofedPdf = makeCommunityTempFile('malware.pdf', 'MZ_NOT_A_REAL_PDF_BINARY', 'application/pdf');

    $webResponse = $this->actingAs($author)->post(route('community.store'), [
        'course_id' => $course->id,
        'title' => 'Domanda con allegato invalido',
        'body' => 'Il testo deve comunque essere salvato nonostante il file spoofato.',
        'attachment' => $spoofedPdf,
    ]);

    $thread = Thread::query()->where('title', 'Domanda con allegato invalido')->firstOrFail();

    $webResponse->assertRedirect(route('community.show', $thread))
        ->assertSessionHas('success')
        ->assertSessionHas('warning')
        ->assertSessionHasErrors('attachment');

    expect($thread->stored_file_id)->toBeNull();
    Event::assertDispatched(ThreadCreated::class, static fn (ThreadCreated $e): bool => $e->threadId === $thread->id);

    $invalidExe = makeCommunityTempFile('script.exe', 'plain executable content', 'application/octet-stream');

    $jsonReplyResponse = $this->actingAs($peer)->postJson(route('community.reply', $thread), [
        'body' => 'Risposta valida anche con allegato rifiutato.',
        'attachment' => $invalidExe,
    ]);

    $jsonReplyResponse->assertCreated()
        ->assertJsonPath('stored_file_id', null)
        ->assertJsonStructure(['id', 'thread_id', 'stored_file_id', 'attachment_error', 'errors' => ['attachment']]);

    expect($jsonReplyResponse->json('attachment_error'))->not->toBeNull();
    Event::assertDispatched(ReplyCreated::class);
});

test('unresolved questions filter lists only open threads without a correct reply in enrolled courses', function (): void {
    $enrolledCourse = Course::factory()->create();
    $otherCourse = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $enrolledCourse->id]);

    $unresolved = Thread::factory()->create([
        'course_id' => $enrolledCourse->id,
        'title' => 'Quesito ancora aperto e irrisolto',
    ]);
    $resolved = Thread::factory()->create([
        'course_id' => $enrolledCourse->id,
        'title' => 'Quesito già risolto',
    ]);
    Reply::factory()->correct()->create(['thread_id' => $resolved->id]);

    $closed = Thread::factory()->closed()->create([
        'course_id' => $enrolledCourse->id,
        'title' => 'Discussione chiusa archiviata',
    ]);
    $outsiderThread = Thread::factory()->create([
        'course_id' => $otherCourse->id,
        'title' => 'Discussione di un altro corso',
    ]);

    $this->actingAs($student)
        ->get(route('community.index', ['filter' => 'unresolved']))
        ->assertOk()
        ->assertSee($unresolved->title)
        ->assertDontSee($resolved->title)
        ->assertDontSee($closed->title)
        ->assertDontSee($outsiderThread->title);
});

test('closed thread rejects new replies with 403', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $closedThread = Thread::factory()->closed()->create(['course_id' => $course->id]);

    $this->actingAs($student)
        ->post(route('community.reply', $closedThread), [
            'body' => 'Provo a rispondere a thread chiuso.',
        ])
        ->assertForbidden();
});

test('C, C++ and C# stay three different tags, also next to a tag saved before the fix', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    // Saved by the old code: "C#" got the slug of "C".
    $legacy = Tag::query()->create(['slug' => 'c', 'name' => 'C#']);

    foreach (['C, C++, C#', 'c, c++, c#'] as $tags) {
        $this->actingAs($student)->postJson(route('community.store'), [
            'course_id' => $course->id,
            'title' => 'Dubbio sui puntatori',
            'body' => 'Qualcuno mi spiega la differenza?',
            'tags' => $tags,
        ])->assertCreated();
    }

    expect(Tag::query()->orderBy('name')->pluck('name')->all())->toBe(['C', 'C#', 'C++'])
        ->and($legacy->refresh()->slug)->toBe('c')
        ->and(Thread::query()->latest('id')->firstOrFail()->tags()->count())->toBe(3);
});

test('a thread view counts once per person per session and never for its author', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $reader = User::factory()->create();
    $other = User::factory()->create();
    foreach ([$author, $reader, $other] as $user) {
        CourseEnrollment::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
    }
    $thread = Thread::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);

    foreach ([$author, $reader, $reader, $other, $author, $reader] as $user) {
        $this->actingAs($user)->get(route('community.show', $thread))->assertOk();
    }

    expect($thread->refresh()->views_count)->toBe(2);
});

test('the student chooses the course of a new discussion or upload, unless there is only one', function (): void {
    $student = User::factory()->create();
    $courses = Course::factory()->count(2)->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $courses[0]->id]);

    $this->actingAs($student);
    foreach ([route('community.create'), route('materials.index')] as $page) {
        $this->get($page)->assertOk()->assertDontSee("Scegli l'insegnamento…", false);
    }

    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $courses[1]->id]);
    foreach ([route('community.create'), route('materials.index')] as $page) {
        $this->get($page)->assertOk()->assertSee("<option value=\"\">Scegli l'insegnamento…</option>", false);
    }

    // Coming from a course, that one is already chosen.
    $this->get(route('community.create', ['course' => $courses[1]->id]))->assertOk()->assertViewHas('selectedCourseId', $courses[1]->id);
});
