<?php

declare(strict_types=1);

use App\Http\Controllers\Frontend\PrototypeController;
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

Route::get('/login', [PrototypeController::class, 'login'])->name('identity.login');
Route::post('/login', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('identity.login.submit');

Route::get('/register', [RegisterController::class, 'create'])
    ->middleware('guest')
    ->name('identity.register');
Route::post('/register', [RegisterController::class, 'store'])
    ->middleware(['guest', 'honeypot', 'throttle:identity.register'])
    ->name('identity.register.submit');

Route::get('/reset-password', [PrototypeController::class, 'resetPassword'])->name('identity.reset-password');
Route::post('/reset-password', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('identity.reset-password.submit');

Route::get('/profile', [PrototypeController::class, 'profile'])->name('identity.profile');
Route::post('/profile', [PrototypeController::class, 'handleDemoPost'])
    ->middleware('honeypot')
    ->name('identity.profile.update');

Route::get('/settings', [PrototypeController::class, 'settings'])->name('identity.settings');
