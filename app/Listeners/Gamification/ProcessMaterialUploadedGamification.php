<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\MaterialUploaded;
use App\Services\Gamification\BadgeNotificationService;
use App\Services\Gamification\GamificationEngineService;

final class ProcessMaterialUploadedGamification
{
    public function __construct(
        private readonly GamificationEngineService $engine,
        private readonly BadgeNotificationService $notifier,
    ) {}

    public function handle(MaterialUploaded $event): void
    {
        $result = $this->engine->handleMaterialUploaded($event);
        $this->notifier->notifyIfCurrentSession($event->uploaderId, $result);
    }
}
