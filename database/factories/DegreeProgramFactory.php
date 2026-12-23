<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DegreeProgram;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DegreeProgram>
 */
class DegreeProgramFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Ingegneria '.fake()->unique()->words(2, true);
        $suffix = (string) fake()->unique()->numberBetween(100, 999);

        return [
            'code' => 'L-'.strtoupper(Str::random(3)).$suffix,
            'name' => $name,
            'slug' => Str::slug($name).'-'.$suffix,
            'department' => 'Dipartimento di Ingegneria Elettrica e dell\'Informazione',
            'duration_years' => 3,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
