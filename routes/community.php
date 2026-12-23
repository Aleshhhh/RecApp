<?php

declare(strict_types=1);

use App\Http\Controllers\Frontend\PrototypeController;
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

Route::redirect('/community', '/subjects')->name('community.index');

Route::get('/threads/create', [PrototypeController::class, 'threadCreate'])->name('community.create');
Route::post('/threads/create', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('community.store');

Route::get('/threads/{id}', [PrototypeController::class, 'threadShow'])->name('community.show');
Route::post('/threads/{id}/reply', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('community.reply');
