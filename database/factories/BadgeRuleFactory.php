<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GamificationEventType;
use App\Models\Badge;
use App\Models\BadgeRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BadgeRule>
 */
class BadgeRuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'badge_id' => Badge::factory(),
            'event_type' => GamificationEventType::Login,
            'metric' => BadgeRule::METRIC_COUNT,
            'threshold' => 1,
        ];
    }

    public function streak(int $days = 5): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => GamificationEventType::Login,
            'metric' => BadgeRule::METRIC_STREAK,
            'threshold' => $days,
        ]);
    }
}
