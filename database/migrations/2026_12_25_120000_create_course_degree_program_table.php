<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_degree_program', function (Blueprint $table): void {
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('degree_program_id')->constrained('degree_programs')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['course_id', 'degree_program_id']);
            $table->index('degree_program_id', 'course_degree_program_program_idx');
        });

        $existingCourses = DB::table('courses')
            ->select(['id', 'degree_program_id'])
            ->get();

        if ($existingCourses->isNotEmpty()) {
            $now = now();
            $rows = [];

            foreach ($existingCourses as $course) {
                $rows[] = [
                    'course_id' => (int) $course->id,
                    'degree_program_id' => (int) $course->degree_program_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('course_degree_program')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_degree_program');
    }
};
