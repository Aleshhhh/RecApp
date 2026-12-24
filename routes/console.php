<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('materials:cleanup-orphans')->dailyAt('03:00');
