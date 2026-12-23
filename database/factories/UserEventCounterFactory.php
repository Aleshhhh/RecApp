<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GamificationEventType;
use App\Models\User;
use App\Models\UserEventCounter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserEventCounter>
 */
class UserEventCounterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'event_type' => GamificationEventType::Login,
            'count' => 1,
            'last_event_at' => now(),
        ];
    }
}
