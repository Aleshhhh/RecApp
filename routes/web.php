<?php

declare(strict_types=1);

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (): View => view('welcome'))->name('home');

require __DIR__.'/identity.php';
require __DIR__.'/materials.php';
require __DIR__.'/study-plans.php';
require __DIR__.'/community.php';
require __DIR__.'/gamification.php';
require __DIR__.'/admin.php';
