<?php

declare(strict_types=1);

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\CloseThreadRequest;
use App\Http\Requests\Community\IndexThreadsRequest;
use App\Http\Requests\Community\MarkCorrectReplyRequest;
use App\Http\Requests\Community\StoreReplyRequest;
use App\Http\Requests\Community\StoreThreadRequest;
use App\Models\Course;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\Thread;
use App\Services\Community\CommunityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

final class ThreadController extends Controller
{
    public function __construct(
        private readonly CommunityService $communityService,
    ) {}

    public function index(IndexThreadsRequest $request): View|JsonResponse
    {
        $user = $this->authenticatedUser($request);

        $rawCourse = $request->validated('course');
        $courseId = is_numeric($rawCourse) ? (int) $rawCourse : null;
        $rawFilter = $request->validated('filter');
        $filter = is_string($rawFilter) ? $rawFilter : 'all';
        $rawSearch = $request->validated('q');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $courses = $this->communityService->accessibleCourses($user);
        $accessibleCourseIds = $courses->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        if ($courseId !== null) {
            if (! in_array($courseId, $accessibleCourseIds, true)) {
                abort(403, 'Non sei iscritto al corso selezionato.');
            }
            $scopedCourseIds = [$courseId];
        } else {
            $scopedCourseIds = $accessibleCourseIds;
        }

        $threads = $this->communityService->listThreads($user, $courseId, $filter, $search, preResolvedCourseIds: $scopedCourseIds);
        $unresolvedThreads = $this->communityService->unresolvedThreads($user, $courseId, preResolvedCourseIds: $scopedCourseIds);

        if ($request->expectsJson()) {
            return response()->json([
                'threads' => $threads->items(),
                'unresolved' => $unresolvedThreads,
                'meta' => [
                    'current_page' => $threads->currentPage(),
                    'last_page' => $threads->lastPage(),
                    'total' => $threads->total(),
                ],
            ]);
        }

        return view('community.index', [
            'courses' => $courses,
            'threads' => $threads,
            'unresolvedThreads' => $unresolvedThreads,
            'selectedCourseId' => $courseId,
            'activeFilter' => $filter,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Thread::class);

        $user = $this->authenticatedUser($request);
        $courses = $this->communityService->writableCourses($user);
        $selectedCourseId = is_numeric($request->query('course'))
            ? (int) $request->query('course')
            : $courses->first()?->id;

        return view('community.create', [
            'courses' => $courses,
            'selectedCourseId' => $selectedCourseId,
        ]);
    }

    public function store(StoreThreadRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{course_id: int|string, title: string, body: string, tags?: string|null} $validated */
        $validated = $request->validated();
        $course = Course::query()->findOrFail((int) $validated['course_id']);

        Gate::authorize('create', [Thread::class, $course]);

        $attachment = $request->file('attachment') ?? $request->file('file');
        $uploadedFile = $attachment instanceof UploadedFile ? $attachment : null;

        $result = $this->communityService->createThread(
            author: $user,
            course: $course,
            title: $validated['title'],
            body: $validated['body'],
            tags: $validated['tags'] ?? null,
            attachment: $uploadedFile,
        );

        $thread = $result['thread'];
        $attachmentError = $result['attachment_error'];

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $thread->id,
                'url' => route('community.show', $thread),
                'stored_file_id' => $thread->stored_file_id,
                'attachment_error' => $attachmentError,
                'errors' => $attachmentError !== null ? ['attachment' => [$attachmentError]] : [],
            ], 201);
        }

        $redirect = redirect()
            ->route('community.show', $thread)
            ->with('success', 'Discussione pubblicata nella community.');

        if ($attachmentError !== null) {
            return $redirect
                ->with('warning', 'Discussione pubblicata, ma allegato rifiutato: '.$attachmentError)
                ->withErrors(['attachment' => $attachmentError]);
        }

        return $redirect;
    }

    public function show(Request $request, Thread $thread): View|JsonResponse
    {
        Gate::authorize('view', $thread);

        $user = $this->authenticatedUser($request);
        $thread = $this->communityService->recordViewAndLoad($thread, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'thread' => $thread,
                'replies' => $thread->replies,
            ]);
        }

        return view('community.show', [
            'thread' => $thread,
            'currentUser' => $user,
            'isArchived' => $thread->course !== null && $thread->course->isArchived(),
            'canClose' => Gate::allows('close', $thread),
            'canMarkCorrect' => Gate::allows('markCorrectReply', $thread),
            'canReply' => Gate::allows('reply', $thread),
        ]);
    }

    public function reply(StoreReplyRequest $request, Thread $thread): RedirectResponse|JsonResponse
    {
        Gate::authorize('reply', $thread);

        $user = $this->authenticatedUser($request);

        /** @var array{body: string} $validated */
        $validated = $request->validated();

        $attachment = $request->file('attachment') ?? $request->file('file');
        $uploadedFile = $attachment instanceof UploadedFile ? $attachment : null;

        $result = $this->communityService->createReply(
            author: $user,
            thread: $thread,
            body: $validated['body'],
            attachment: $uploadedFile,
        );

        $reply = $result['reply'];
        $attachmentError = $result['attachment_error'];

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $reply->id,
                'thread_id' => $thread->id,
                'stored_file_id' => $reply->stored_file_id,
                'attachment_error' => $attachmentError,
                'errors' => $attachmentError !== null ? ['attachment' => [$attachmentError]] : [],
            ], 201);
        }

        $redirect = redirect()
            ->route('community.show', $thread)
            ->with('success', 'Risposta pubblicata con successo.');

        if ($attachmentError !== null) {
            return $redirect
                ->with('warning', 'Risposta pubblicata, ma allegato rifiutato: '.$attachmentError)
                ->withErrors(['attachment' => $attachmentError]);
        }

        return $redirect;
    }

    public function threadAttachment(Request $request, Thread $thread): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $thread);

        $thread->loadMissing('storedFile');

        return $this->respondWithAttachment($request, $thread->storedFile, 'Allegato non trovato per questa discussione.');
    }

    public function replyAttachment(Request $request, Thread $thread, Reply $reply): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $thread);

        if ($reply->thread_id !== $thread->id) {
            abort(404, 'Risposta non appartenente a questa discussione.');
        }

        $reply->loadMissing('storedFile');

        return $this->respondWithAttachment($request, $reply->storedFile, 'Allegato non trovato per questa risposta.');
    }

    private function respondWithAttachment(Request $request, ?StoredFile $storedFile, string $notFoundMessage): RedirectResponse|JsonResponse
    {
        if ($storedFile === null) {
            abort(404, $notFoundMessage);
        }

        $url = $this->communityService->attachmentUrl($storedFile);

        if ($request->expectsJson()) {
            return response()->json(['url' => $url]);
        }

        return redirect()->away($url);
    }

    public function close(CloseThreadRequest $request, Thread $thread): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $closedThread = $this->communityService->closeThread($user, $thread);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $closedThread->id,
                'status' => $closedThread->status->value,
                'closed_at' => $closedThread->closed_at?->toIso8601String(),
            ]);
        }

        return redirect()
            ->route('community.show', $closedThread)
            ->with('success', 'Discussione chiusa correttamente.');
    }

    public function markCorrect(MarkCorrectReplyRequest $request, Thread $thread, Reply $reply): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $wasOpen = $thread->isOpen();
        $result = $this->communityService->markReplyCorrect(
            author: $user,
            thread: $thread,
            reply: $reply,
            closeThread: (bool) ($request->validated('close_thread') ?? false),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'thread_id' => $result['thread']->id,
                'reply_id' => $result['reply']->id,
                'status' => $result['thread']->status->value,
                'is_correct' => $result['reply']->is_correct,
                'newly_marked' => $result['newly_marked'],
            ]);
        }

        $message = $result['newly_marked']
            ? 'Risposta segnata come soluzione!'
            : 'Questa risposta era già segnata come soluzione.';

        if ($wasOpen && $result['thread']->isClosed()) {
            $message .= ' Discussione chiusa.';
        }

        return redirect()
            ->route('community.show', $result['thread'])
            ->with('success', $message);
    }
}
