<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\UserLoggedIn;
use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;

final class ProcessUserLoggedInGamification
{
    public function __construct(
        private readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    public function handle(UserLoggedIn $event): void
    {
        $result = $this->engine->handleUserLoggedIn($event);
        $this->notifier->notifyIfCurrentSession($event->userId, $result);
    }
}
