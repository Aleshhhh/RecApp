<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

require __DIR__.'/identity.php';
require __DIR__.'/materials.php';
require __DIR__.'/study-plans.php';
require __DIR__.'/community.php';
require __DIR__.'/gamification.php';
require __DIR__.'/admin.php';

// Nginx sends here the uploads it refuses before PHP can see them (docker/nginx).
Route::get('/upload-too-large', static fn () => abort(413))->name('upload-too-large');

Route::fallback(static fn () => abort(404))->name('fallback');
