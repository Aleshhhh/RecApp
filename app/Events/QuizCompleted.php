<?php

declare(strict_types=1);

namespace App\Events;

use DateTimeImmutable;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class QuizCompleted
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public int $studyPlanId,
        public int $quizId,
        public int $quizAttemptId,
        public float $scorePercentage,
        public bool $passed,
        public DateTimeImmutable $occurredAt,
        public bool $isDueReview = false,
    ) {}
}
