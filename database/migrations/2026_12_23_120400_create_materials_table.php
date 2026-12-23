<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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

            $table->index(['course_id', 'type']);
            $table->index(['course_id', 'academic_year']);
            $table->index(['course_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
