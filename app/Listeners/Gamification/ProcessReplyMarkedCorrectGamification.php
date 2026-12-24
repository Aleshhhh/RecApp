<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\ReplyMarkedCorrect;
use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;

final class ProcessReplyMarkedCorrectGamification
{
    public function __construct(
        private readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    public function handle(ReplyMarkedCorrect $event): void
    {
        $result = $this->engine->handleReplyMarkedCorrect($event);
        $this->notifier->notifyIfCurrentSession($event->replyAuthorId, $result);
    }
}
