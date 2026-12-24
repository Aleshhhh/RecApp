<?php

declare(strict_types=1);

use App\Http\Controllers\Community\ThreadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Community Routes (Track D)
|--------------------------------------------------------------------------
|
| Course Q&A threads, replies, optional attachments, unresolved questions,
| thread closure, and marking replies as correct.
|
*/

Route::middleware('auth')->group(static function (): void {
    Route::get('/community', [ThreadController::class, 'index'])->name('community.index');

    Route::get('/threads/create', [ThreadController::class, 'create'])->name('community.create');
    Route::post('/threads/create', [ThreadController::class, 'store'])
        ->middleware(['honeypot', 'throttle:materials.upload'])
        ->name('community.store');

    Route::get('/threads/{thread}', [ThreadController::class, 'show'])
        ->whereNumber('thread')
        ->name('community.show');
    Route::post('/threads/{thread}/reply', [ThreadController::class, 'reply'])
        ->whereNumber('thread')
        ->middleware(['honeypot', 'throttle:materials.upload'])
        ->name('community.reply');

    Route::get('/threads/{thread}/attachment', [ThreadController::class, 'threadAttachment'])
        ->whereNumber('thread')
        ->name('community.threads.attachment');
    Route::get('/threads/{thread}/replies/{reply}/attachment', [ThreadController::class, 'replyAttachment'])
        ->whereNumber(['thread', 'reply'])
        ->scopeBindings()
        ->name('community.replies.attachment');

    Route::patch('/threads/{thread}/close', [ThreadController::class, 'close'])
        ->whereNumber('thread')
        ->middleware('honeypot')
        ->name('community.close');
    Route::patch('/threads/{thread}/replies/{reply}/correct', [ThreadController::class, 'markCorrect'])
        ->whereNumber(['thread', 'reply'])
        ->scopeBindings()
        ->middleware('honeypot')
        ->name('community.replies.mark-correct');
});
