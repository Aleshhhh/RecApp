<?php

declare(strict_types=1);

use App\Http\Controllers\Frontend\PrototypeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Gamification Routes (Track D)
|--------------------------------------------------------------------------
|
| Student points, streaks, badge showcase, general leaderboard,
| and study plan leaderboards.
|
*/

Route::get('/leaderboard', [PrototypeController::class, 'leaderboard'])->name('gamification.leaderboard');
