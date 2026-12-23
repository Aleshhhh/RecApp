<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class ReplyCreated
{
    use Dispatchable;

    public function __construct(
        public int $replyId,
        public int $threadId,
        public int $threadAuthorId,
        public int $authorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
