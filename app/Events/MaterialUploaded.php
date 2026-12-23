<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class MaterialUploaded
{
    use Dispatchable;

    public function __construct(
        public int $materialId,
        public int $courseId,
        public int $uploaderId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
