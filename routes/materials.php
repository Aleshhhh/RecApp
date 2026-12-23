<?php

declare(strict_types=1);

use App\Http\Controllers\Frontend\PrototypeController;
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

Route::get('/subjects', [PrototypeController::class, 'subjects'])->name('materials.subjects');
Route::get('/subjects/{id}/{tab?}', [PrototypeController::class, 'subject'])
    ->where('tab', 'leaderboard|plans|materials|community')
    ->name('materials.subject');

Route::get('/materials', [PrototypeController::class, 'materials'])->name('materials.index');
Route::post('/materials', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('materials.store');
