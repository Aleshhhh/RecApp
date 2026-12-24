<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\ReplyMarkedCorrect;

final class ProcessReplyMarkedCorrectGamification extends AbstractGamificationListener
{
    public function handle(ReplyMarkedCorrect $event): void
    {
        $this->notify($event->replyAuthorId, $this->engine->handleReplyMarkedCorrect($event));
    }
}
