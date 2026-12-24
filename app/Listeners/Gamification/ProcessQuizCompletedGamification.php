<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\QuizCompleted;
use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;
use App\Services\Gamification\LeaderboardService;

final class ProcessQuizCompletedGamification
{
    public function __construct(
        private readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    public function handle(QuizCompleted $event): void
    {
        $result = $this->engine->handleQuizCompleted($event);
        LeaderboardService::forgetStudyPlanCache($event->studyPlanId);
        $this->notifier->notifyIfCurrentSession($event->userId, $result);
    }
}
