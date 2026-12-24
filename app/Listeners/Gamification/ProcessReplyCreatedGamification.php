<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\ReplyCreated;

final class ProcessReplyCreatedGamification extends AbstractGamificationListener
{
    public function handle(ReplyCreated $event): void
    {
        $this->notify($event->authorId, $this->engine->handleReplyCreated($event));
    }
}
