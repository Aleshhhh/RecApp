<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Contracts\DTO\StoredFileData;
use App\Contracts\EnrollmentCheckerContract;
use App\Contracts\FileStorageContract;
use App\Enums\ThreadStatus;
use App\Events\ReplyCreated;
use App\Events\ReplyMarkedCorrect;
use App\Events\ThreadCreated;
use App\Models\Course;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\Tag;
use App\Models\Thread;
use App\Models\User;
use App\Support\SearchPattern;
use DateTimeImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class CommunityService
{
    public function __construct(
        private readonly EnrollmentCheckerContract $enrollmentChecker,
        private readonly FileStorageContract $fileStorage,
    ) {}

    /**
     * @return Collection<int, Course>
     */
    public function accessibleCourses(User $user): Collection
    {
        return Course::accessibleFor($user, $this->enrollmentChecker);
    }

    /**
     * @return Collection<int, Course>
     */
    public function writableCourses(User $user): Collection
    {
        return Course::accessibleFor($user, $this->enrollmentChecker, includeArchived: false);
    }

    /**
     * @param  list<int>|null  $preResolvedCourseIds
     * @return LengthAwarePaginator<int, Thread>
     */
    public function listThreads(
        User $user,
        ?int $courseId = null,
        string $filter = 'all',
        ?string $search = null,
        ?array $preResolvedCourseIds = null,
    ): LengthAwarePaginator {
        $accessibleCourseIds = $preResolvedCourseIds ?? $this->resolveAccessibleCourseIds($user, $courseId);

        if ($accessibleCourseIds === []) {
            return Thread::query()
                ->whereRaw('1 = 0')
                ->paginate(15);
        }

        $query = Thread::query()
            ->whereIn('course_id', $accessibleCourseIds)
            ->with(['course', 'author', 'storedFile', 'correctReply', 'tags'])
            ->withCount('replies');

        match ($filter) {
            'unresolved' => $query->unresolved(),
            'resolved' => $query->whereHas('replies', static fn (Builder $q): Builder => $q->where('is_correct', true)),
            'closed' => $query->closed(),
            'open' => $query->open(),
            default => null,
        };

        $trimmedSearch = $search !== null ? trim($search) : '';

        if ($trimmedSearch !== '') {
            $pattern = SearchPattern::contains($trimmedSearch);
            $query->where(static function (Builder $subQuery) use ($pattern): void {
                $subQuery->where('title', 'ilike', $pattern)
                    ->orWhere('body', 'ilike', $pattern);
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @param  list<int>|null  $preResolvedCourseIds
     * @return Collection<int, Thread>
     */
    public function unresolvedThreads(User $user, ?int $courseId = null, int $limit = 6, ?array $preResolvedCourseIds = null): Collection
    {
        $accessibleCourseIds = $preResolvedCourseIds ?? $this->resolveAccessibleCourseIds($user, $courseId);

        if ($accessibleCourseIds === []) {
            return new Collection;
        }

        return Thread::query()
            ->whereIn('course_id', $accessibleCourseIds)
            ->unresolved()
            ->with(['course', 'author', 'tags'])
            ->withCount('replies')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Persist a new Thread while isolating optional attachment validation errors (UML 3.5).
     *
     * @param  list<string>|string|null  $tags
     * @return array{thread: Thread, attachment_error: string|null}
     */
    public function createThread(
        User $author,
        Course $course,
        string $title,
        string $body,
        array|string|null $tags = null,
        ?UploadedFile $attachment = null,
    ): array {
        if ($course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        if (! $author->isAdmin() && ! $this->enrollmentChecker->isEnrolled($author->id, $course->id)) {
            abort(403, 'Devi essere iscritto al corso per aprire una discussione.');
        }

        [$storedFileData, $attachmentError] = $this->storeOptionalAttachment($attachment, $author->id);
        $normalizedTags = $this->normalizeTags($tags);

        try {
            $thread = DB::transaction(function () use ($author, $course, $title, $body, $normalizedTags, $storedFileData): Thread {
                $storedFileId = $this->persistStoredFile($storedFileData, $author->id);

                $thread = Thread::query()->create([
                    'course_id' => $course->id,
                    'author_id' => $author->id,
                    'stored_file_id' => $storedFileId,
                    'title' => trim($title),
                    'body' => trim($body),
                    'status' => ThreadStatus::Open,
                    'views_count' => 0,
                ]);

                $this->syncTags($thread, $normalizedTags);

                return $thread;
            });
        } catch (Throwable $exception) {
            if ($storedFileData !== null) {
                $this->fileStorage->delete($storedFileData->storagePath);
            }

            throw $exception;
        }

        ThreadCreated::dispatch(
            $thread->id,
            $course->id,
            $author->id,
            new DateTimeImmutable,
        );

        return [
            'thread' => $thread->fresh(['course', 'author', 'storedFile', 'tags']) ?? $thread,
            'attachment_error' => $attachmentError,
        ];
    }

    /**
     * Persist a new Reply while isolating optional attachment validation errors (UML 3.6).
     *
     * @return array{reply: Reply, attachment_error: string|null}
     */
    public function createReply(
        User $author,
        Thread $thread,
        string $body,
        ?UploadedFile $attachment = null,
    ): array {
        $thread->loadMissing('course.archive');

        if ($thread->course !== null && $thread->course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        if (! $thread->isOpen()) {
            abort(403, 'Non è possibile rispondere a una discussione chiusa.');
        }

        if (! $author->isAdmin() && ! $this->enrollmentChecker->isEnrolled($author->id, $thread->course_id)) {
            abort(403, 'Devi essere iscritto al corso per rispondere a questa discussione.');
        }

        [$storedFileData, $attachmentError] = $this->storeOptionalAttachment($attachment, $author->id);

        try {
            $reply = DB::transaction(function () use ($author, $thread, $body, $storedFileData): Reply {
                $lockedThread = Thread::query()
                    ->whereKey($thread->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedThread->isOpen()) {
                    abort(403, 'Non è possibile rispondere a una discussione chiusa.');
                }

                $storedFileId = $this->persistStoredFile($storedFileData, $author->id);

                return Reply::query()->create([
                    'thread_id' => $lockedThread->id,
                    'author_id' => $author->id,
                    'stored_file_id' => $storedFileId,
                    'body' => trim($body),
                    'is_correct' => false,
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedFileData !== null) {
                $this->fileStorage->delete($storedFileData->storagePath);
            }

            throw $exception;
        }

        ReplyCreated::dispatch(
            $reply->id,
            $thread->id,
            $thread->author_id ?? 0,
            $author->id,
            new DateTimeImmutable,
        );

        return [
            'reply' => $reply->fresh(['author', 'storedFile']) ?? $reply,
            'attachment_error' => $attachmentError,
        ];
    }

    public function closeThread(User $actor, Thread $thread): Thread
    {
        $thread->loadMissing('course.archive');

        if ($thread->course !== null && $thread->course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        return DB::transaction(static function () use ($thread): Thread {
            $lockedThread = Thread::query()
                ->whereKey($thread->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedThread->isClosed()) {
                throw ValidationException::withMessages([
                    'thread' => 'La discussione è già chiusa.',
                ]);
            }

            $lockedThread->update([
                'status' => ThreadStatus::Closed,
                'closed_at' => now(),
            ]);

            return $lockedThread->fresh(['course', 'author', 'storedFile', 'tags']) ?? $lockedThread;
        });
    }

    /**
     * Atomically pin a peer's reply as the accepted solution, optionally closing the thread,
     * and dispatch ReplyMarkedCorrect exactly once.
     *
     * @return array{thread: Thread, reply: Reply, newly_marked: bool}
     */
    public function markReplyCorrect(
        User $author,
        Thread $thread,
        Reply $reply,
        bool $closeThread = false,
    ): array {
        $thread->loadMissing('course.archive');

        if ($thread->course !== null && $thread->course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        if ($reply->thread_id !== $thread->id) {
            abort(404, 'Risposta non appartenente a questa discussione.');
        }

        if ($reply->author_id !== null && $reply->author_id === $author->id) {
            throw ValidationException::withMessages([
                'reply' => 'Non puoi segnare come corretta una tua stessa risposta.',
            ]);
        }

        $result = DB::transaction(static function () use ($thread, $reply, $closeThread): array {
            $lockedThread = Thread::query()
                ->whereKey($thread->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedThread->acceptsSolution()) {
                throw ValidationException::withMessages([
                    'thread' => 'Non puoi modificare la soluzione di una discussione chiusa.',
                ]);
            }

            // An already closed thread keeps its closing date.
            $closeThread = $closeThread && $lockedThread->isOpen();

            $lockedReply = Reply::query()
                ->whereKey($reply->id)
                ->where('thread_id', $lockedThread->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReply->isCorrect()) {
                if ($closeThread) {
                    $lockedThread->update([
                        'status' => ThreadStatus::Closed,
                        'closed_at' => now(),
                    ]);
                }

                return [
                    'thread' => $lockedThread->fresh() ?? $lockedThread,
                    'reply' => $lockedReply,
                    'newly_marked' => false,
                ];
            }

            Reply::query()
                ->where('thread_id', $lockedThread->id)
                ->where('is_correct', true)
                ->update([
                    'is_correct' => false,
                    'marked_correct_at' => null,
                ]);

            $lockedReply->update([
                'is_correct' => true,
                'marked_correct_at' => now(),
            ]);

            if ($closeThread) {
                $lockedThread->update([
                    'status' => ThreadStatus::Closed,
                    'closed_at' => now(),
                ]);
            }

            return [
                'thread' => $lockedThread->fresh() ?? $lockedThread,
                'reply' => $lockedReply->fresh() ?? $lockedReply,
                'newly_marked' => true,
            ];
        });

        if ($result['newly_marked'] && $result['reply']->author_id !== null) {
            ReplyMarkedCorrect::dispatch(
                $result['reply']->id,
                $result['thread']->id,
                $result['thread']->author_id ?? 0,
                $result['reply']->author_id,
                new DateTimeImmutable,
            );
        }

        return $result;
    }

    public function recordViewAndLoad(Thread $thread, User $viewer): Thread
    {
        $seenKey = "community.viewed_threads.{$viewer->id}.{$thread->id}";

        if ($thread->author_id !== $viewer->id && ! session()->has($seenKey)) {
            $thread->increment('views_count');
            session()->put($seenKey, true);
        }

        $thread->refresh();
        $thread->load([
            'course.archive',
            'author',
            'storedFile',
            'tags',
            'replies.author',
            'replies.storedFile',
        ]);

        return $thread;
    }

    public function attachmentUrl(StoredFile $storedFile, int $expirationMinutes = 15): string
    {
        return $this->fileStorage->temporaryUrl($storedFile->storage_path, $expirationMinutes, $storedFile->original_name);
    }

    /**
     * @return list<int>
     */
    private function resolveAccessibleCourseIds(User $user, ?int $courseId): array
    {
        $accessibleIds = $this->accessibleCourses($user)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($courseId === null) {
            return $accessibleIds;
        }

        if (! in_array($courseId, $accessibleIds, true)) {
            abort(403, 'Non sei iscritto al corso selezionato.');
        }

        return [$courseId];
    }

    /**
     * Only ValidationException is caught so invalid attachments never block thread/reply creation
     * while infrastructure failures still surface manifestly (Fail-Fast).
     *
     * @return array{0: StoredFileData|null, 1: string|null}
     */
    private function storeOptionalAttachment(?UploadedFile $attachment, int $uploaderId): array
    {
        if ($attachment === null) {
            return [null, null];
        }

        try {
            return [$this->fileStorage->store($attachment, $uploaderId, 'community'), null];
        } catch (ValidationException $exception) {
            $message = implode(' ', $exception->validator->errors()->all());

            return [null, $message !== '' ? $message : 'Allegato non valido.'];
        }
    }

    private function persistStoredFile(?StoredFileData $data, int $uploaderId): ?int
    {
        if ($data === null) {
            return null;
        }

        return StoredFile::createFromDto($data, $uploaderId)->id;
    }

    /**
     * @param  list<string>|string|null  $tags
     * @return list<string>
     */
    private function normalizeTags(array|string|null $tags): array
    {
        $rawItems = is_string($tags)
            ? explode(',', $tags)
            : ($tags ?? []);

        $normalized = [];
        $seen = [];

        foreach ($rawItems as $item) {
            $clean = mb_substr(trim($item), 0, 30);

            if ($clean === '') {
                continue;
            }

            $key = mb_strtolower($clean);

            if (array_key_exists($key, $seen)) {
                continue;
            }

            $seen[$key] = true;
            $normalized[] = $clean;

            if (count($normalized) >= 5) {
                break;
            }
        }

        return $normalized;
    }

    /**
     * @param  list<string>  $tagNames
     */
    private function syncTags(Thread $thread, array $tagNames): void
    {
        if ($tagNames === []) {
            $thread->tags()->detach();

            return;
        }

        $tagIds = [];
        foreach ($tagNames as $name) {
            $tagIds[] = $this->resolveTag($name)->id;
        }

        $thread->tags()->sync($tagIds);
    }

    private function resolveTag(string $name): Tag
    {
        $slug = $this->tagSlug($name);
        $tag = Tag::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
            ?? Tag::query()->firstWhere('slug', $slug);

        if ($tag !== null && $this->tagSlug($tag->name) === $slug) {
            return $tag;
        }

        // A tag saved before '+' and '#' counted keeps its slug, even if another name now maps to it.
        return Tag::query()->firstOrCreate(
            ['slug' => $tag === null ? $slug : $slug.'-tag'],
            ['name' => $name],
        );
    }

    private function tagSlug(string $name): string
    {
        $slug = Str::slug($name, dictionary: ['+' => 'plus', '#' => 'sharp', '@' => 'at']);

        return $slug !== '' ? $slug : mb_strtolower($name);
    }
}
