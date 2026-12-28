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
    ->block() // Sent twice in the same instant, the second form waits and finds the limit (ADR-016).
    ->name('identity.register.submit');
Route::get('/register/verify/{token}', [RegisterController::class, 'verify'])
    ->where('token', '[A-Za-z0-9._-]+')
    ->middleware(['guest', 'throttle:identity.email-verify'])
    ->name('identity.register.verify');

Route::get('/reset-password', [PasswordResetController::class, 'create'])
    ->middleware('guest')
    ->name('identity.reset-password');
Route::post('/reset-password', [PasswordResetController::class, 'store'])
    ->middleware(['guest', 'honeypot', 'throttle:identity.reset-password'])
    ->name('identity.reset-password.submit');
Route::get('/reset-password/confirm/{token}', [PasswordResetController::class, 'showResetForm'])
    ->where('token', '[A-Za-z0-9._-]+')
    ->middleware(['guest', 'throttle:identity.email-verify'])
    ->name('identity.password.reset.form');
Route::post('/reset-password/confirm', [PasswordResetController::class, 'update'])
    ->middleware(['guest', 'honeypot', 'throttle:identity.email-verify'])
    ->name('identity.password.reset.update');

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
