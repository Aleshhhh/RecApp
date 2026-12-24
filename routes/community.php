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
        ->middleware('honeypot')
        ->name('community.store');

    Route::get('/threads/{thread}', [ThreadController::class, 'show'])->name('community.show');
    Route::post('/threads/{thread}/reply', [ThreadController::class, 'reply'])
        ->middleware('honeypot')
        ->name('community.reply');

    Route::get('/threads/{thread}/attachment', [ThreadController::class, 'threadAttachment'])
        ->name('community.threads.attachment');
    Route::get('/threads/{thread}/replies/{reply}/attachment', [ThreadController::class, 'replyAttachment'])
        ->name('community.replies.attachment');

    Route::patch('/threads/{thread}/close', [ThreadController::class, 'close'])
        ->middleware('honeypot')
        ->name('community.close');
    Route::patch('/threads/{thread}/replies/{reply}/correct', [ThreadController::class, 'markCorrect'])
        ->middleware('honeypot')
        ->name('community.replies.mark-correct');
});
