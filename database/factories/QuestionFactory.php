<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'position' => 1,
            'type' => QuestionType::MultipleChoice,
            'prompt' => fake()->sentence().'?',
            'options' => ['Opzione A', 'Opzione B', 'Opzione C', 'Opzione D'],
            'correct_answer' => 'Opzione A',
            'explanation' => fake()->optional()->sentence(),
        ];
    }

    public function openEnded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => QuestionType::OpenEnded,
            'options' => null,
            'correct_answer' => 'Risposta di riferimento per l\'autoverifica.',
        ]);
    }
}
