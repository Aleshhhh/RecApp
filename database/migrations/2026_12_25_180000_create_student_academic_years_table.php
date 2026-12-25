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
        Schema::create('student_academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_profile_id')->unique()->constrained('student_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('year_of_study');
            $table->timestamps();

            $table->index('year_of_study');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE student_academic_years ADD CONSTRAINT student_academic_years_bounds CHECK (year_of_study >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_academic_years');
    }
};
