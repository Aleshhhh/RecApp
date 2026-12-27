<?php

declare(strict_types=1);
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Fastest of three identical runs, in seconds. One run alone also measures class loading, Blade
 * compilation and a busy machine; a query that is really slow is slow every time.
 */
function fastestRun(callable $run): float
{
    $best = INF;

    for ($try = 0; $try < 3; $try++) {
        $start = microtime(true);
        $run();
        $best = min($best, microtime(true) - $start);
    }

    return $best;
}
