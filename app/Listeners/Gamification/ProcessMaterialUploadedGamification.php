<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\MaterialUploaded;

final class ProcessMaterialUploadedGamification extends AbstractGamificationListener
{
    public function handle(MaterialUploaded $event): void
    {
        $this->notify($event->uploaderId, $this->engine->handleMaterialUploaded($event));
    }
}
