<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\StudyFileCompleted;
use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;
use App\Services\Gamification\LeaderboardService;

final class ProcessStudyFileCompletedGamification
{
    public function __construct(
        private readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    public function handle(StudyFileCompleted $event): void
    {
        $result = $this->engine->handleStudyFileCompleted($event);
        LeaderboardService::forgetStudyPlanCache($event->studyPlanId);
        $this->notifier->notifyIfCurrentSession($event->userId, $result);
    }
}
