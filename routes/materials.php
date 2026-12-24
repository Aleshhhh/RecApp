<?php

declare(strict_types=1);

use App\Http\Controllers\Frontend\PrototypeController;
use App\Http\Controllers\Materials\CourseController;
use App\Http\Controllers\Materials\MaterialController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Materials Routes (Track B)
|--------------------------------------------------------------------------
|
| Degree programs, courses, elective enrollments, material uploads,
| search filters, and authenticated Silo downloads.
|
*/

Route::middleware('auth')->group(static function (): void {
    Route::get('/subjects', [CourseController::class, 'index'])->name('materials.subjects');
    Route::get('/subjects/{course}/{tab?}', [CourseController::class, 'show'])
        ->where('tab', 'leaderboard|plans|materials|community')
        ->name('materials.subject');
    Route::post('/subjects/{course}/enroll', [CourseController::class, 'enroll'])
        ->middleware('honeypot')
        ->name('materials.courses.enroll');
    Route::delete('/subjects/{course}/enroll', [CourseController::class, 'unenroll'])
        ->middleware('honeypot')
        ->name('materials.courses.unenroll');

    Route::post('/materials', [MaterialController::class, 'store'])
        ->middleware(['honeypot', 'throttle:materials.upload'])
        ->name('materials.store');
    Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])
        ->middleware('honeypot')
        ->name('materials.destroy');
});

Route::get('/materials', [PrototypeController::class, 'materials'])->name('materials.index');
