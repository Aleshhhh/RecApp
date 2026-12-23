<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SystemEventLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemEventLog>
 */
class SystemEventLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_user_id' => User::factory(),
            'event_type' => 'system.event',
            'level' => 'info',
            'description' => fake()->sentence(),
            'context' => ['source' => 'factory'],
            'ip_address' => fake()->ipv4(),
            'created_at' => now(),
        ];
    }
}
