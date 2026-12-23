<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MaterialType;
use App\Models\Course;
use App\Models\Material;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'author_id' => User::factory(),
            'stored_file_id' => StoredFile::factory(),
            'title' => ucfirst(fake()->words(4, true)),
            'description' => fake()->sentence(),
            'type' => fake()->randomElement(MaterialType::cases()),
            'academic_year' => '2026/2027',
            'download_count' => 0,
        ];
    }

    public function ofType(MaterialType $type): static
    {
        return $this->state(fn (): array => [
            'type' => $type,
        ]);
    }
}
