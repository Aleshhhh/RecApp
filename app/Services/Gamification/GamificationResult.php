<?php

declare(strict_types=1);

namespace App\Services\Gamification;

final readonly class GamificationResult
{
    /**
     * @param  list<array{badge_id: int, slug: string, name: string, icon_key: string, points: int}>  $unlockedBadges
     * @param  list<array{id: int, title: string, points: int}>  $completedMissions
     */
    public function __construct(
        public bool $awarded,
        public string $reason,
        public int $basePoints = 0,
        public int $badgePoints = 0,
        public int $streakBonusPoints = 0,
        public int $totalPointsAwarded = 0,
        public int $currentStreak = 0,
        public int $longestStreak = 0,
        public array $unlockedBadges = [],
        public int $missionPoints = 0,
        public array $completedMissions = [],
    ) {}

    public static function skipped(string $reason, int $currentStreak = 0, int $longestStreak = 0): self
    {
        return new self(
            awarded: false,
            reason: $reason,
            currentStreak: $currentStreak,
            longestStreak: $longestStreak,
        );
    }
}
