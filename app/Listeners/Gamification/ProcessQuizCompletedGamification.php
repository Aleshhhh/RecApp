<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\QuizCompleted;
use App\Services\Gamification\LeaderboardService;

final class ProcessQuizCompletedGamification extends AbstractGamificationListener
{
    public function handle(QuizCompleted $event): void
    {
        $result = $this->engine->handleQuizCompleted($event);
        if (! $result->awarded) {
            LeaderboardService::forgetStudyPlanCache($event->studyPlanId);
        }
        $this->notify($event->userId, $result);
    }
}
