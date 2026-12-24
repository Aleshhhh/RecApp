<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('source_study_plan_id')->nullable()->constrained('study_plans')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->boolean('spaced_retrieval_enabled')->default(true);
            $table->boolean('is_public')->default(true);
            $table->timestamps();

            $table->index(['course_id', 'is_public', 'created_at'], 'study_plans_course_public_created_idx');
            $table->index(['course_id', 'created_at']);
            $table->index('author_id');
            $table->index('source_study_plan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plans');
    }
};
