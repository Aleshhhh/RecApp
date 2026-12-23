<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class ThreadCreated
{
    use Dispatchable;

    public function __construct(
        public int $threadId,
        public int $courseId,
        public int $authorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
