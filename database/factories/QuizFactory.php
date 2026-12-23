<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\StudyPlanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_plan_item_id' => StudyPlanItem::factory(),
            'title' => sprintf('Quiz: %s', fake()->words(3, true)),
            'description' => fake()->optional()->sentence(),
            'pass_threshold_percent' => null,
        ];
    }
}
