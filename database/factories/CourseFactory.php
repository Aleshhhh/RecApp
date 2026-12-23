<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Course;
use App\Models\DegreeProgram;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true));
        $suffix = (string) fake()->unique()->numberBetween(100, 999);

        return [
            'degree_program_id' => DegreeProgram::factory(),
            'code' => 'CRS-'.strtoupper(Str::random(3)).$suffix,
            'name' => $name,
            'slug' => Str::slug($name).'-'.$suffix,
            'description' => fake()->sentence(),
            'credits' => fake()->randomElement([6, 9, 12]),
            'year_of_study' => fake()->numberBetween(1, 3),
            'semester' => fake()->numberBetween(1, 2),
            'professor_name' => 'Prof. '.fake()->name(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
