<?php

declare(strict_types=1);

use App\Http\Controllers\Frontend\PrototypeController;
use App\Http\Controllers\StudyPlans\StudyPlanController;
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

Route::middleware('auth')->group(static function (): void {
    Route::get('/plans/create', [StudyPlanController::class, 'create'])->name('study-plans.create');
    Route::post('/plans/create', [StudyPlanController::class, 'store'])
        ->middleware('honeypot')
        ->name('study-plans.store');
    Route::patch('/plans/{studyPlan}', [StudyPlanController::class, 'update'])
        ->middleware('honeypot')
        ->name('study-plans.update');
    Route::delete('/plans/{studyPlan}', [StudyPlanController::class, 'destroy'])
        ->name('study-plans.destroy');
    Route::post('/plans/{studyPlan}/clone', [StudyPlanController::class, 'clone'])
        ->middleware('honeypot')
        ->name('study-plans.clone');
});

Route::get('/plans/{id}', [PrototypeController::class, 'planShow'])->name('study-plans.show');
Route::post('/plans/{id}/complete', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('study-plans.complete');
