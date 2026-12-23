<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StudyItemStatus;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyPlanItemState>
 */
class StudyPlanItemStateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_plan_progress_id' => StudyPlanProgress::factory(),
            'study_plan_item_id' => StudyPlanItem::factory(),
            'status' => StudyItemStatus::Locked,
            'last_page_viewed' => 0,
            'consecutive_quiz_passes' => 0,
            'unlocked_at' => null,
            'completed_at' => null,
            'next_review_date' => null,
        ];
    }

    public function unlocked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StudyItemStatus::Unlocked,
            'unlocked_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StudyItemStatus::Completed,
            'unlocked_at' => now()->subMinutes(10),
            'completed_at' => now(),
        ]);
    }
}
