<?php

declare(strict_types=1);
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\User;
use App\Services\StudyPlans\StudyProgressService;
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

/**
 * The quiz of a file opens when the file is completed.
 */
function completeFile(User $student, StudyPlan $plan, StudyPlanItem $item): void
{
    app(StudyProgressService::class)->completeItem($student, $plan, $item, $item->material?->storedFile?->page_count);
}

function pdfWithPages(int $pages, array $drawings = []): string
{
    $kids = implode(' ', array_map(static fn (int $page): string => ($page + 2).' 0 R', range(1, $pages)));
    $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[{$kids}]/Count {$pages}>>endobj\n";

    foreach (range(1, $pages) as $page) {
        $drawing = $drawings[$page - 1] ?? '';
        $content = $page + 2 + $pages;
        $pdf .= ($page + 2)." 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Contents {$content} 0 R/Resources<</Font<</F1<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>>>>>>>endobj\n"
            ."{$content} 0 obj<</Length ".strlen($drawing).">>stream\n{$drawing}\nendstream endobj\n";
    }

    return $pdf."trailer<</Root 1 0 R>>\n%%EOF";
}
