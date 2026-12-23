<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class UserLoggedIn
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public DateTimeImmutable $occurredAt,
        public ?string $ipAddress = null,
    ) {}
}
