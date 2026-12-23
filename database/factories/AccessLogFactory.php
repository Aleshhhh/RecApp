<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccessStatus;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessLog>
 */
class AccessLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email' => sprintf('%s@studenti.poliba.it', fake()->userName()),
            'status' => AccessStatus::Allowed,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'failure_reason' => null,
            'created_at' => now(),
        ];
    }

    public function allowed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccessStatus::Allowed,
            'failure_reason' => null,
        ]);
    }

    public function denied(string $reason = 'Credenziali non valide'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccessStatus::Denied,
            'failure_reason' => $reason,
        ]);
    }
}
