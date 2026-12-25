<?php

declare(strict_types=1);

use App\Http\Controllers\Gamification\LeaderboardController;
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

Route::middleware('auth')->group(static function (): void {
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('gamification.leaderboard');
    Route::get('/leaderboard/plans/{studyPlan}', [LeaderboardController::class, 'studyPlan'])
        ->whereNumber('studyPlan')
        ->name('gamification.leaderboard.study-plan');
    Route::get('/badges', [LeaderboardController::class, 'badges'])->name('gamification.badges');
    Route::get('/missions/daily', [LeaderboardController::class, 'dailyMissions'])->name('gamification.daily-missions');
});
