<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionOption;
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
            'correct_answer' => null,
            'explanation' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Question $question): void {
            if ($question->isMultipleChoice() && $question->questionOptions()->doesntExist()) {
                $defaults = ['Opzione A', 'Opzione B', 'Opzione C', 'Opzione D'];
                foreach ($defaults as $index => $label) {
                    QuestionOption::query()->create([
                        'question_id' => $question->id,
                        'position' => $index + 1,
                        'label' => $label,
                        'is_correct' => $index === 0,
                    ]);
                }
            }
        });
    }

    /**
     * @param  list<string>  $labels
     */
    public function withOptions(array $labels, string $correctLabel): static
    {
        return $this->afterCreating(function (Question $question) use ($labels, $correctLabel): void {
            $question->questionOptions()->delete();

            foreach ($labels as $index => $label) {
                QuestionOption::query()->create([
                    'question_id' => $question->id,
                    'position' => $index + 1,
                    'label' => $label,
                    'is_correct' => $label === $correctLabel,
                ]);
            }
        });
    }

    public function openEnded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => QuestionType::OpenEnded,
            'correct_answer' => 'Risposta di riferimento per l\'autoverifica.',
        ]);
    }
}
