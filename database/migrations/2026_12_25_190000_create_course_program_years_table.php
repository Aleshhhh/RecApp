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
        Schema::create('course_program_years', function (Blueprint $table): void {
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('degree_program_id')->constrained('degree_programs')->cascadeOnDelete();
            $table->unsignedTinyInteger('year_of_study');
            $table->timestamps();

            $table->primary(['course_id', 'degree_program_id']);
            $table->index(['degree_program_id', 'year_of_study'], 'course_program_years_program_year_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE course_program_years ADD CONSTRAINT course_program_years_bounds CHECK (year_of_study >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_program_years');
    }
};
