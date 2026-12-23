<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reply>
 */
class ReplyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'thread_id' => Thread::factory(),
            'author_id' => User::factory(),
            'stored_file_id' => null,
            'body' => fake()->paragraph(),
            'is_correct' => false,
            'marked_correct_at' => null,
        ];
    }

    public function correct(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_correct' => true,
            'marked_correct_at' => now(),
        ]);
    }

    public function withAttachment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stored_file_id' => StoredFile::factory(),
        ]);
    }
}
