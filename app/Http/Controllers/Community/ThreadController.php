<?php

declare(strict_types=1);

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\StoreReplyRequest;
use App\Http\Requests\Community\StoreThreadRequest;
use App\Models\Course;
use App\Models\Reply;
use App\Models\Thread;
use App\Models\User;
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

    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', Thread::class);

        /** @var User $user */
        $user = $request->user();

        $courseId = is_numeric($request->query('course')) ? (int) $request->query('course') : null;
        $rawFilter = $request->query('filter', 'all');
        $filter = is_string($rawFilter) ? $rawFilter : 'all';
        $rawSearch = $request->query('q', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $courses = $this->communityService->accessibleCourses($user);
        $threads = $this->communityService->listThreads($user, $courseId, $filter, $search);
        $unresolvedThreads = $this->communityService->unresolvedThreads($user, $courseId);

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
        /** @var User $user */
        $user = $request->user();
        $courses = $this->communityService->accessibleCourses($user);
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
        /** @var User $user */
        $user = $request->user();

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

        $thread->increment('views_count');
        $thread->refresh();
        $thread->load([
            'course',
            'author',
            'storedFile',
            'replies.author',
            'replies.storedFile',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'thread' => $thread,
                'replies' => $thread->replies,
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        return view('community.show', [
            'thread' => $thread,
            'currentUser' => $user,
            'canClose' => Gate::allows('close', $thread),
            'canMarkCorrect' => Gate::allows('markCorrectReply', $thread),
            'canReply' => Gate::allows('reply', $thread),
        ]);
    }

    public function reply(StoreReplyRequest $request, Thread $thread): RedirectResponse|JsonResponse
    {
        Gate::authorize('reply', $thread);

        /** @var User $user */
        $user = $request->user();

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

        if ($thread->storedFile === null) {
            abort(404, 'Allegato non trovato per questa discussione.');
        }

        $url = $this->communityService->attachmentUrl($thread->storedFile);

        if ($request->expectsJson()) {
            return response()->json(['url' => $url]);
        }

        return redirect()->away($url);
    }

    public function replyAttachment(Request $request, Thread $thread, Reply $reply): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $thread);

        if ($reply->thread_id !== $thread->id) {
            abort(404, 'Risposta non appartenente a questa discussione.');
        }

        $reply->loadMissing('storedFile');

        if ($reply->storedFile === null) {
            abort(404, 'Allegato non trovato per questa risposta.');
        }

        $url = $this->communityService->attachmentUrl($reply->storedFile);

        if ($request->expectsJson()) {
            return response()->json(['url' => $url]);
        }

        return redirect()->away($url);
    }
}
