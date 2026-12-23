<?php

declare(strict_types=1);

namespace App\Contracts;

use DateTimeImmutable;

interface SpacedRetrievalStrategyInterface
{
    public function calculateNextReviewDate(
        float $scorePercentage,
        int $consecutivePasses,
        DateTimeImmutable $completedAt,
        ?float $passThreshold = null,
    ): DateTimeImmutable;

    public function isPassingScore(float $scorePercentage, ?float $passThreshold = null): bool;
}
