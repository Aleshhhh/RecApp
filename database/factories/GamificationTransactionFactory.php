<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GamificationEventType;
use App\Models\GamificationTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GamificationTransaction>
 */
class GamificationTransactionFactory extends Factory
{
    protected $model = GamificationTransaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $occurredAt = now();

        return [
            'user_id' => User::factory(),
            'event_type' => GamificationEventType::Login,
            'deduplication_key' => 'tx:'.Str::uuid()->toString(),
            'points_awarded' => 10,
            'awarded_on' => $occurredAt->toDateString(),
            'metadata' => null,
            'occurred_at' => $occurredAt,
        ];
    }
}
