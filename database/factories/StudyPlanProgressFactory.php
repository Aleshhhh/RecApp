<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyPlanProgress>
 */
class StudyPlanProgressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_plan_id' => StudyPlan::factory(),
            'user_id' => User::factory(),
            'completion_percentage' => 0.0,
            'average_quiz_score' => null,
            'started_at' => now(),
            'completed_at' => null,
            'last_activity_at' => now(),
        ];
    }
}
