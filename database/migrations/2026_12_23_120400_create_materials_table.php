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
        Schema::create('materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('stored_file_id')->unique()->constrained('stored_files')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('type', 32)->index();
            $table->string('academic_year', 16)->index();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();

            $table->index('author_id');
            $table->index(['course_id', 'author_id'], 'materials_course_author_idx');
            $table->index(['course_id', 'type', 'academic_year', 'created_at'], 'materials_course_type_year_created_idx');
            $table->index(['course_id', 'academic_year']);
            $table->index(['course_id', 'created_at']);
            $table->index(['course_id', 'download_count'], 'materials_course_downloads_idx');
            $table->index(['course_id', 'title'], 'materials_course_title_idx');
            $table->index('created_at', 'materials_created_at_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE materials ADD CONSTRAINT materials_download_count_nonneg CHECK (download_count >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
