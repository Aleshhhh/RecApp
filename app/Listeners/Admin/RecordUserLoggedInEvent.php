<?php

declare(strict_types=1);

namespace App\Listeners\Admin;

use App\Events\UserLoggedIn;
use App\Models\SystemEventLog;

final class RecordUserLoggedInEvent
{
    public function handle(UserLoggedIn $event): void
    {
        SystemEventLog::query()->create([
            'actor_user_id' => $event->userId,
            'event_type' => 'identity.user_logged_in',
            'level' => 'info',
            'description' => 'Accesso utente registrato tramite evento di dominio.',
            'context' => [
                'occurred_at' => $event->occurredAt->format(DATE_ATOM),
            ],
            'ip_address' => $event->ipAddress,
        ]);
    }
}
