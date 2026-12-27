<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('materials:cleanup-orphans')->dailyAt('03:00');
Schedule::command('gamification:assign-daily-missions')->dailyAt('00:00')->timezone('Europe/Rome');
Schedule::command('identity:purge-unverified')->everyFiveMinutes();
