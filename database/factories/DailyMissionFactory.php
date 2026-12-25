<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DailyMission;
use App\Models\DailyMissionTemplate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyMission>
 */
class DailyMissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'daily_mission_template_id' => DailyMissionTemplate::factory(),
            'mission_date' => CarbonImmutable::now('Europe/Rome')->toDateString(),
            'progress_count' => 0,
            'target_count' => 1,
            'points_awarded' => 0,
            'completed_at' => null,
        ];
    }
}
