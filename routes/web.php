<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

require __DIR__.'/identity.php';
require __DIR__.'/materials.php';
require __DIR__.'/study-plans.php';
require __DIR__.'/community.php';
require __DIR__.'/gamification.php';
require __DIR__.'/admin.php';

Route::fallback(static fn (): Response => response()->view('errors.404', [], 404))->name('fallback');
