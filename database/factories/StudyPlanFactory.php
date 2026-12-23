<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Course;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyPlan>
 */
class StudyPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'author_id' => User::factory(),
            'source_study_plan_id' => null,
            'title' => sprintf('Percorso %s', fake()->words(3, true)),
            'description' => fake()->optional()->sentence(),
            'spaced_retrieval_enabled' => true,
            'is_public' => true,
        ];
    }

    public function privatePlan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_public' => false,
        ]);
    }

    public function withoutSpacedRetrieval(): static
    {
        return $this->state(fn (array $attributes): array => [
            'spaced_retrieval_enabled' => false,
        ]);
    }
}
