<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Course;
use App\Models\DegreeProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class PoliBaEngineering2026CatalogSeeder extends Seeder
{
    /**
     * Seed all 13 Politecnico di Bari Engineering Bachelor's degree programs (2026/2027 cohort,
     * 26 active curricula) idempotently without modifying existing 2024 L8-INF-AUT/L8-INF-SAI courses.
     */
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/poliba_engineering_2026.json');

        if (! File::exists($jsonPath)) {
            throw new RuntimeException("Catalog data file not found at [{$jsonPath}].");
        }

        /** @var mixed $decoded */
        $decoded = json_decode(File::get($jsonPath), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException('PoliBa 2026/2027 catalog JSON must decode to a list of degree programs.');
        }

        $now = now();

        DB::transaction(static function () use ($decoded, $now): void {
            /** @var array<string, Course> $coursesByCode */
            $coursesByCode = Course::query()->get()->keyBy('code')->all();

            foreach ($decoded as $programData) {
                if (! is_array($programData)) {
                    throw new RuntimeException('Each degree program entry in catalog JSON must be an object.');
                }

                $programCode = self::requireString($programData, 'code');
                $programName = self::requireString($programData, 'name');
                $department = self::requireString($programData, 'department');
                $durationYears = self::requireInt($programData, 'duration_years');
                $coursesList = $programData['courses'] ?? null;

                if (! is_array($coursesList)) {
                    throw new RuntimeException("Degree program [{$programCode}] is missing a valid courses array.");
                }

                $degreeProgram = DegreeProgram::query()->updateOrCreate(
                    ['code' => $programCode],
                    [
                        'name' => $programName,
                        'slug' => Str::slug($programCode.'-'.$programName),
                        'department' => $department,
                        'duration_years' => $durationYears,
                        'is_active' => true,
                    ],
                );

                $pivotRows = [];
                $yearOverrideRows = [];

                foreach ($coursesList as $courseData) {
                    if (! is_array($courseData)) {
                        throw new RuntimeException("Invalid course entry inside degree program [{$programCode}].");
                    }

                    $courseCode = self::requireString($courseData, 'code');
                    $courseName = self::requireString($courseData, 'name');
                    $credits = self::requireInt($courseData, 'credits');
                    $year = self::requireInt($courseData, 'year');
                    $cycle = isset($courseData['cycle']) && is_string($courseData['cycle']) ? $courseData['cycle'] : null;
                    $hours = isset($courseData['hours']) && is_string($courseData['hours']) ? $courseData['hours'] : null;

                    $course = $coursesByCode[$courseCode] ?? null;

                    if ($course === null) {
                        $descriptionParts = array_values(array_filter([$hours, $cycle]));
                        $course = Course::query()->create([
                            'degree_program_id' => $degreeProgram->id,
                            'code' => $courseCode,
                            'name' => $courseName,
                            'slug' => Str::slug($courseName.'-'.$courseCode),
                            'description' => $descriptionParts !== [] ? implode(' · ', $descriptionParts) : null,
                            'credits' => max(1, $credits),
                            'year_of_study' => max(1, $year),
                            'semester' => self::cycleToSemester($cycle),
                            'is_active' => true,
                        ]);

                        $coursesByCode[$courseCode] = $course;
                    }

                    $pivotRows[] = [
                        'course_id' => $course->id,
                        'degree_program_id' => $degreeProgram->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $yearOverrideRows[] = [
                        'course_id' => $course->id,
                        'degree_program_id' => $degreeProgram->id,
                        'year_of_study' => max(1, $year),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($pivotRows !== []) {
                    DB::table('course_degree_program')->insertOrIgnore($pivotRows);
                }

                if ($yearOverrideRows !== []) {
                    DB::table('course_program_years')->upsert(
                        $yearOverrideRows,
                        ['course_id', 'degree_program_id'],
                        ['year_of_study', 'updated_at'],
                    );
                }
            }
        });
    }

    private static function cycleToSemester(?string $cycle): int
    {
        if ($cycle === 'Secondo Ciclo Semestrale') {
            return 2;
        }

        return 1;
    }

    /**
     * @param  array<mixed>  $payload
     */
    private static function requireString(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new RuntimeException("Catalog JSON entry missing non-empty string field [{$key}].");
        }

        return trim($value);
    }

    /**
     * @param  array<mixed>  $payload
     */
    private static function requireInt(array $payload, string $key): int
    {
        $value = $payload[$key] ?? null;

        if (! is_int($value) || $value < 1) {
            throw new RuntimeException("Catalog JSON entry missing positive integer field [{$key}].");
        }

        return $value;
    }
}
