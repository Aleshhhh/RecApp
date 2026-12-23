<?php

declare(strict_types=1);

use App\Contracts\SystemParameterContract;
use App\Services\StudyPlans\SpacedRetrievalService;

function makeInMemoryParameters(float $threshold = 75.0): SystemParameterContract
{
    return new class($threshold) implements SystemParameterContract
    {
        public function __construct(private readonly float $threshold) {}

        public function get(string $key, mixed $default = null): mixed
        {
            return $key === 'study_plans.quiz_pass_threshold_percent' ? $this->threshold : $default;
        }

        public function getInt(string $key, int $default): int
        {
            return $default;
        }

        public function getFloat(string $key, float $default): float
        {
            return $key === 'study_plans.quiz_pass_threshold_percent' ? $this->threshold : $default;
        }

        public function getBool(string $key, bool $default): bool
        {
            return $default;
        }

        public function getString(string $key, string $default): string
        {
            return $default;
        }

        public function set(string $key, mixed $value, ?int $updatedByUserId = null): void {}

        public function forget(string $key): void {}
    };
}

test('SpacedRetrievalService evaluates passing threshold from SystemParameter and explicit override', function (): void {
    $service = new SpacedRetrievalService(makeInMemoryParameters(75.0));

    expect($service->isPassingScore(75.0))->toBeTrue()
        ->and($service->isPassingScore(74.99))->toBeFalse()
        ->and($service->isPassingScore(80.0, 85.0))->toBeFalse()
        ->and($service->isPassingScore(85.0, 85.0))->toBeTrue();

    $customThresholdService = new SpacedRetrievalService(makeInMemoryParameters(60.0));
    expect($customThresholdService->isPassingScore(60.0))->toBeTrue();
});

test('SpacedRetrievalService calculates deterministic review intervals for failed, standard and mastery attempts', function (): void {
    $service = new SpacedRetrievalService(makeInMemoryParameters(75.0));
    $completedAt = new DateTimeImmutable('2026-12-23T10:00:00+01:00');

    // Failed attempt -> +1 day
    expect($service->calculateNextReviewDate(50.0, 3, $completedAt)->format('Y-m-d'))
        ->toBe('2026-12-24');

    // Standard passing ladder: 1->3d, 2->7d, 3->14d, 4->30d, 5+->60d
    expect($service->calculateNextReviewDate(80.0, 1, $completedAt)->format('Y-m-d'))->toBe('2026-12-26')
        ->and($service->calculateNextReviewDate(80.0, 2, $completedAt)->format('Y-m-d'))->toBe('2026-12-30')
        ->and($service->calculateNextReviewDate(80.0, 3, $completedAt)->format('Y-m-d'))->toBe('2027-01-06')
        ->and($service->calculateNextReviewDate(80.0, 4, $completedAt)->format('Y-m-d'))->toBe('2027-01-22')
        ->and($service->calculateNextReviewDate(80.0, 7, $completedAt)->format('Y-m-d'))->toBe('2027-02-21');

    // Mastery bonus (>= 95% on 2nd+ pass adds +25% rounded up: 7 -> 9 days)
    expect($service->calculateNextReviewDate(100.0, 2, $completedAt)->format('Y-m-d'))
        ->toBe('2027-01-01');
});

test('SpacedRetrievalService fails fast on out-of-range score or negative consecutive passes', function (): void {
    $service = new SpacedRetrievalService(makeInMemoryParameters(75.0));
    $now = new DateTimeImmutable('2026-12-23T10:00:00+01:00');

    expect(fn () => $service->isPassingScore(-1.0))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->isPassingScore(100.1))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->calculateNextReviewDate(80.0, -1, $now))->toThrow(InvalidArgumentException::class);
});
