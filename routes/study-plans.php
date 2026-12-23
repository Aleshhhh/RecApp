<?php

declare(strict_types=1);

use App\Http\Controllers\Frontend\PrototypeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Study Plans Routes (Track C)
|--------------------------------------------------------------------------
|
| Study plan CRUD, import/clone, PDF viewer progress, sequential unlock,
| quizzes, spaced retrieval scheduling, and question reports.
|
*/

Route::get('/dashboard', [PrototypeController::class, 'dashboard'])->name('dashboard');
Route::redirect('/plans', '/subjects')->name('study-plans.index');

Route::get('/plans/create', [PrototypeController::class, 'planCreate'])->name('study-plans.create');
Route::post('/plans/create', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('study-plans.store');

Route::get('/plans/{id}', [PrototypeController::class, 'planShow'])->name('study-plans.show');
Route::post('/plans/{id}/complete', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('study-plans.complete');
