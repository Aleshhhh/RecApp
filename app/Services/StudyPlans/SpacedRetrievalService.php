<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\SpacedRetrievalStrategyInterface;
use App\Contracts\SystemParameterContract;
use DateTimeImmutable;
use InvalidArgumentException;

final class SpacedRetrievalService implements SpacedRetrievalStrategyInterface
{
    private const string THRESHOLD_PARAM_KEY = 'study_plans.quiz_pass_threshold_percent';

    private const float DEFAULT_PASS_THRESHOLD = 75.0;

    private const int FAILED_REVIEW_DAYS = 1;

    /**
     * Deterministic interval ladder (days) indexed by consecutive pass count.
     *
     * @var array<int, int>
     */
    private const array PASS_INTERVAL_DAYS = [
        1 => 3,
        2 => 7,
        3 => 14,
        4 => 30,
        5 => 60,
    ];

    public function __construct(
        private readonly SystemParameterContract $parameters,
    ) {}

    public function calculateNextReviewDate(
        float $scorePercentage,
        int $consecutivePasses,
        DateTimeImmutable $completedAt,
        ?float $passThreshold = null,
    ): DateTimeImmutable {
        $this->assertValidScore($scorePercentage);

        if ($consecutivePasses < 0) {
            throw new InvalidArgumentException('Il numero di superamenti consecutivi non può essere negativo.');
        }

        if (! $this->isPassingScore($scorePercentage, $passThreshold)) {
            return $completedAt->modify(sprintf('+%d days', self::FAILED_REVIEW_DAYS));
        }

        $effectivePassStep = max(1, min(5, $consecutivePasses));
        $days = self::PASS_INTERVAL_DAYS[$effectivePassStep];

        if ($scorePercentage >= 95.0 && $effectivePassStep >= 2) {
            $days = (int) ceil($days * 1.25);
        }

        return $completedAt->modify(sprintf('+%d days', $days));
    }

    public function isPassingScore(float $scorePercentage, ?float $passThreshold = null): bool
    {
        $this->assertValidScore($scorePercentage);

        $threshold = $passThreshold ?? $this->parameters->getFloat(
            self::THRESHOLD_PARAM_KEY,
            self::DEFAULT_PASS_THRESHOLD,
        );

        $this->assertValidScore($threshold);

        return $scorePercentage >= $threshold;
    }

    private function assertValidScore(float $score): void
    {
        if (is_nan($score) || $score < 0.0 || $score > 100.0) {
            throw new InvalidArgumentException('La percentuale deve essere compresa tra 0 e 100.');
        }
    }
}
