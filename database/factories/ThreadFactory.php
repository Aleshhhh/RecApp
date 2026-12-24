<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ThreadStatus;
use App\Models\Course;
use App\Models\StoredFile;
use App\Models\Tag;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Thread>
 */
class ThreadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'author_id' => User::factory(),
            'stored_file_id' => null,
            'title' => sprintf('Dubbio su %s', fake()->words(3, true)),
            'body' => fake()->paragraph(),
            'status' => ThreadStatus::Open,
            'views_count' => 0,
            'closed_at' => null,
        ];
    }

    /**
     * @param  list<string>  $names
     */
    public function withTags(array $names): static
    {
        return $this->afterCreating(function (Thread $thread) use ($names): void {
            $tagIds = [];
            foreach ($names as $name) {
                $clean = mb_substr(trim($name), 0, 40);
                if ($clean === '') {
                    continue;
                }
                $slug = Str::slug($clean);
                $tag = Tag::query()->firstOrCreate(
                    ['slug' => $slug !== '' ? $slug : mb_strtolower($clean)],
                    ['name' => $clean],
                );
                $tagIds[] = $tag->id;
            }
            $thread->tags()->sync($tagIds);
        });
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ThreadStatus::Closed,
            'closed_at' => now(),
        ]);
    }

    public function withAttachment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stored_file_id' => StoredFile::factory(),
        ]);
    }
}
