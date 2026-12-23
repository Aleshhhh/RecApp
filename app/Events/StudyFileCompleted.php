<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class StudyFileCompleted
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public int $studyPlanId,
        public int $studyPlanItemId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
