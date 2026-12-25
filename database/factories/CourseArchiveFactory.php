<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseArchive>
 */
class CourseArchiveFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'archived_by_user_id' => User::factory()->admin(),
            'reason' => 'Fine anno accademico e passaggio a sola lettura storica.',
            'archived_at' => now(),
        ];
    }
}
