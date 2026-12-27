<?php

declare(strict_types=1);

use App\Http\Controllers\StudyPlans\DashboardController;
use App\Http\Controllers\StudyPlans\QuizController;
use App\Http\Controllers\StudyPlans\StudyPlanController;
use App\Http\Controllers\StudyPlans\StudyPlanPlayerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Study Plans Routes (Track C)
|--------------------------------------------------------------------------
|
| Learning dashboard, study plan CRUD, import/clone, PDF viewer progress,
| sequential unlock, quizzes, spaced retrieval scheduling, and question reports.
|
*/

Route::middleware('auth')->group(static function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/plans', [StudyPlanController::class, 'index'])->name('study-plans.index');
    Route::get('/plans/create', [StudyPlanController::class, 'create'])->name('study-plans.create');
    Route::post('/plans/create', [StudyPlanController::class, 'store'])
        ->middleware('honeypot')
        ->name('study-plans.store');
    Route::post('/plans/ai-quiz/generate', [QuizController::class, 'generateAi'])
        ->middleware('throttle:study-plans.ai-quiz')
        ->name('study-plans.quiz.generate-ai');
    Route::get('/plans/{studyPlan}', [StudyPlanPlayerController::class, 'show'])
        ->whereNumber('studyPlan')
        ->name('study-plans.show');
    Route::patch('/plans/{studyPlan}', [StudyPlanController::class, 'update'])
        ->whereNumber('studyPlan')
        ->middleware('honeypot')
        ->name('study-plans.update');
    Route::delete('/plans/{studyPlan}', [StudyPlanController::class, 'destroy'])
        ->whereNumber('studyPlan')
        ->middleware('honeypot')
        ->name('study-plans.destroy');
    Route::post('/plans/{studyPlan}/clone', [StudyPlanController::class, 'clone'])
        ->whereNumber('studyPlan')
        ->middleware('honeypot')
        ->name('study-plans.clone');

    Route::get('/plans/{studyPlan}/items/{item}/pdf-url', [StudyPlanPlayerController::class, 'pdfUrl'])
        ->whereNumber(['studyPlan', 'item'])
        ->scopeBindings()
        ->name('study-plans.items.pdf-url');
    Route::post('/plans/{studyPlan}/items/{item}/page', [StudyPlanPlayerController::class, 'updatePage'])
        ->whereNumber(['studyPlan', 'item'])
        ->scopeBindings()
        ->name('study-plans.items.page');
    Route::post('/plans/{studyPlan}/items/{item}/complete', [StudyPlanPlayerController::class, 'completeItem'])
        ->whereNumber(['studyPlan', 'item'])
        ->scopeBindings()
        ->name('study-plans.items.complete');

    Route::post('/plans/{studyPlan}/items/{item}/quiz/submit', [QuizController::class, 'submit'])
        ->whereNumber(['studyPlan', 'item'])
        ->scopeBindings()
        ->name('study-plans.quiz.submit');
    Route::post('/plans/{studyPlan}/questions/{question}/report', [QuizController::class, 'report'])
        ->whereNumber(['studyPlan', 'question'])
        ->middleware(['honeypot', 'throttle:study-plans.report'])
        ->name('study-plans.questions.report');
    Route::patch('/plans/{studyPlan}/reports/{report}/resolve', [QuizController::class, 'resolveReport'])
        ->whereNumber(['studyPlan', 'report'])
        ->middleware('honeypot')
        ->name('study-plans.reports.resolve');
});
