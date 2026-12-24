<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\ThreadCreated;
use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;

final class ProcessThreadCreatedGamification
{
    public function __construct(
        private readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    public function handle(ThreadCreated $event): void
    {
        $result = $this->engine->handleThreadCreated($event);
        $this->notifier->notifyIfCurrentSession($event->authorId, $result);
    }
}
