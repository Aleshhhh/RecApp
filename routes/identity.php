<?php

declare(strict_types=1);

use App\Http\Controllers\Identity\AuthenticatedSessionController;
use App\Http\Controllers\Identity\PasswordResetController;
use App\Http\Controllers\Identity\ProfileController;
use App\Http\Controllers\Identity\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Identity Routes (Track A)
|--------------------------------------------------------------------------
|
| Authentication, registration (@studenti.poliba.it), student profile,
| and GDPR account deletion routes.
|
*/

Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('identity.login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'honeypot', 'throttle:identity.login'])
    ->name('identity.login.submit');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('identity.logout');

Route::get('/register', [RegisterController::class, 'create'])
    ->middleware('guest')
    ->name('identity.register');
Route::post('/register', [RegisterController::class, 'store'])
    ->middleware(['guest', 'honeypot', 'throttle:identity.register'])
    ->name('identity.register.submit');

Route::get('/reset-password', [PasswordResetController::class, 'create'])
    ->middleware('guest')
    ->name('identity.reset-password');
Route::post('/reset-password', [PasswordResetController::class, 'store'])
    ->middleware(['guest', 'honeypot', 'throttle:identity.login'])
    ->name('identity.reset-password.submit');

Route::middleware('auth')->group(static function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('identity.profile');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->middleware('honeypot')
        ->name('identity.profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->middleware('honeypot')
        ->name('identity.profile.destroy');

    Route::get('/settings', [ProfileController::class, 'settings'])->name('identity.settings');
});
