<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GamificationEventType;
use App\Models\DailyMissionTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DailyMissionTemplate>
 */
class DailyMissionTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => 'mission-'.Str::lower(Str::random(10)),
            'title' => 'Completa un obiettivo di studio',
            'description' => 'Porta a termine una attività attiva per ottenere punti bonus.',
            'event_type' => GamificationEventType::FileCompleted,
            'target_count' => 1,
            'reward_points' => 15,
            'icon_key' => 'sparkles',
            'is_active' => true,
        ];
    }
}
