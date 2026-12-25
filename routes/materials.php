<?php

declare(strict_types=1);

use App\Http\Controllers\Materials\CourseController;
use App\Http\Controllers\Materials\MaterialController;
use App\Http\Controllers\Materials\MaterialReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Materials Routes (Track B)
|--------------------------------------------------------------------------
|
| Degree programs, courses, elective enrollments, material uploads,
| search filters, ratings/reviews, and authenticated Silo downloads.
|
*/

Route::middleware('auth')->group(static function (): void {
    Route::get('/subjects', [CourseController::class, 'index'])->name('materials.subjects');
    Route::get('/subjects/{course}/{tab?}', [CourseController::class, 'show'])
        ->whereNumber('course')
        ->where('tab', 'leaderboard|plans|materials|community')
        ->name('materials.subject');
    Route::post('/subjects/{course}/enroll', [CourseController::class, 'enroll'])
        ->whereNumber('course')
        ->middleware('honeypot')
        ->name('materials.courses.enroll');
    Route::delete('/subjects/{course}/enroll', [CourseController::class, 'unenroll'])
        ->whereNumber('course')
        ->middleware('honeypot')
        ->name('materials.courses.unenroll');

    Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
    Route::post('/materials', [MaterialController::class, 'store'])
        ->middleware(['honeypot', 'throttle:materials.upload'])
        ->name('materials.store');
    Route::get('/materials/{material}/download', [MaterialController::class, 'download'])
        ->whereNumber('material')
        ->name('materials.download');
    Route::get('/materials/{material}/reviews', [MaterialReviewController::class, 'index'])
        ->whereNumber('material')
        ->name('materials.reviews.index');
    Route::post('/materials/{material}/reviews', [MaterialReviewController::class, 'store'])
        ->whereNumber('material')
        ->middleware(['honeypot', 'throttle:materials.review'])
        ->name('materials.reviews.store');
    Route::delete('/materials/{material}/reviews/{review}', [MaterialReviewController::class, 'destroy'])
        ->whereNumber(['material', 'review'])
        ->scopeBindings()
        ->middleware('honeypot')
        ->name('materials.reviews.destroy');
    Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])
        ->whereNumber('material')
        ->middleware('honeypot')
        ->name('materials.destroy');
});
