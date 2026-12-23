<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Material;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyPlanItem>
 */
class StudyPlanItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_plan_id' => StudyPlan::factory(),
            'material_id' => Material::factory(),
            'position' => 1,
            'title' => fake()->optional()->sentence(3),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
