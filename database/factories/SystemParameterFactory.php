<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SystemParameter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemParameter>
 */
class SystemParameterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => sprintf('param.%s', fake()->unique()->slug(2, '_')),
            'value' => fake()->word(),
            'type' => 'string',
            'description' => fake()->sentence(),
            'updated_by_user_id' => null,
        ];
    }
}
