<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes (Track A)
|--------------------------------------------------------------------------
|
| System event logs, system parameters management, and administrative tools.
|
*/

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::patch('/parameters/{parameter}', [AdminController::class, 'updateParameter'])
            ->whereNumber('parameter')
            ->name('parameters.update');
        Route::post('/courses/{course}/archive', [AdminController::class, 'archiveCourse'])
            ->whereNumber('course')
            ->name('courses.archive');
        Route::delete('/courses/{course}/archive', [AdminController::class, 'restoreCourse'])
            ->whereNumber('course')
            ->name('courses.restore');
    });
