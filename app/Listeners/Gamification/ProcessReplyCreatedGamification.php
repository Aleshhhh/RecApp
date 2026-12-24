<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\ReplyCreated;
use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;

final class ProcessReplyCreatedGamification
{
    public function __construct(
        private readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    public function handle(ReplyCreated $event): void
    {
        $result = $this->engine->handleReplyCreated($event);
        $this->notifier->notifyIfCurrentSession($event->authorId, $result);
    }
}
