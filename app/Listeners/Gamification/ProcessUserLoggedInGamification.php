<?php

declare(strict_types=1);

namespace App\Listeners\Gamification;

use App\Events\UserLoggedIn;

final class ProcessUserLoggedInGamification extends AbstractGamificationListener
{
    public function handle(UserLoggedIn $event): void
    {
        $this->notify($event->userId, $this->engine->handleUserLoggedIn($event));
    }
}
