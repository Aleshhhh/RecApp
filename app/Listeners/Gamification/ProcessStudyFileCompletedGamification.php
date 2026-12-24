<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\StudyFileCompleted;
use App\Services\Gamification\LeaderboardService;

final class ProcessStudyFileCompletedGamification extends AbstractGamificationListener
{
    public function handle(StudyFileCompleted $event): void
    {
        $result = $this->engine->handleStudyFileCompleted($event);
        if (! $result->awarded) {
            LeaderboardService::forgetStudyPlanCache($event->studyPlanId);
        }
        $this->notify($event->userId, $result);
    }
}
