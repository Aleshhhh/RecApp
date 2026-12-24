<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\ThreadCreated;

final class ProcessThreadCreatedGamification extends AbstractGamificationListener
{
    public function handle(ThreadCreated $event): void
    {
        $this->notify($event->authorId, $this->engine->handleThreadCreated($event));
    }
}
