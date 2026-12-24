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
        Schema::create('study_plan_progresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_plan_id')->constrained('study_plans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('completion_percentage', 5, 2)->default(0);
            $table->decimal('average_quiz_score', 5, 2)->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->unique(['study_plan_id', 'user_id']);
            $table->index(['study_plan_id', 'completion_percentage', 'average_quiz_score'], 'study_plan_progresses_leaderboard_idx');
            $table->index(['user_id', 'last_activity_at', 'updated_at'], 'study_plan_progresses_user_activity_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE study_plan_progresses ADD CONSTRAINT study_plan_progresses_completion_pct_range CHECK (completion_percentage >= 0 AND completion_percentage <= 100)');
            DB::statement('ALTER TABLE study_plan_progresses ADD CONSTRAINT study_plan_progresses_avg_score_range CHECK (average_quiz_score IS NULL OR (average_quiz_score >= 0 AND average_quiz_score <= 100))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_progresses');
    }
};
