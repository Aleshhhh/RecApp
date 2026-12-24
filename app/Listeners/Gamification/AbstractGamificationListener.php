<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;
use App\Services\Gamification\GamificationResult;

abstract class AbstractGamificationListener
{
    public function __construct(
        protected readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    protected function notify(int $userId, GamificationResult $result): void
    {
        $this->notifier->notifyIfCurrentSession($userId, $result);
    }
}
