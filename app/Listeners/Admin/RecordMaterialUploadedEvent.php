<?php

declare(strict_types=1);

namespace App\Listeners\Admin;

use App\Events\MaterialUploaded;
use App\Models\SystemEventLog;

final class RecordMaterialUploadedEvent
{
    public function handle(MaterialUploaded $event): void
    {
        SystemEventLog::query()->create([
            'actor_user_id' => $event->uploaderId,
            'event_type' => 'materials.uploaded',
            'level' => 'info',
            'description' => sprintf('Caricato nuovo materiale #%d nel corso #%d.', $event->materialId, $event->courseId),
            'context' => [
                'material_id' => $event->materialId,
                'course_id' => $event->courseId,
                'occurred_at' => $event->occurredAt->format(DATE_ATOM),
            ],
        ]);
    }
}
