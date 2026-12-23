<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentProfile>
 */
class StudentProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'degree_program_id' => null,
            'matriculation_number' => (string) fake()->unique()->numberBetween(700000, 999999),
            'enrollment_year' => fake()->numberBetween(2020, 2026),
            'bio' => fake()->optional()->sentence(),
        ];
    }
}
