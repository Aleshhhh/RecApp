<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionReport>
 */
class QuestionReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'reporter_id' => User::factory(),
            'reason' => 'Risposta errata',
            'details' => fake()->sentence(),
            'status' => 'open',
            'resolved_at' => null,
        ];
    }
}
