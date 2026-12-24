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
        Schema::create('quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('total_questions');
            $table->unsignedInteger('correct_answers');
            $table->decimal('score_percentage', 5, 2)->storedAs(
                DB::getDriverName() === 'pgsql'
                    ? 'CASE WHEN total_questions > 0 THEN ROUND((correct_answers::numeric / total_questions::numeric) * 100, 2) ELSE 0 END'
                    : 'CASE WHEN total_questions > 0 THEN ROUND((CAST(correct_answers AS REAL) / total_questions) * 100, 2) ELSE 0 END'
            );
            $table->boolean('passed')->index();
            $table->jsonb('answers')->nullable();
            $table->timestamp('completed_at')->useCurrent()->index();
            $table->timestamps();

            $table->index(['quiz_id', 'user_id', 'completed_at']);
            $table->index(['user_id', 'passed']);
            $table->index(['user_id', 'completed_at'], 'quiz_attempts_user_completed_idx');
            $table->index(['user_id', 'quiz_id', 'score_percentage'], 'quiz_attempts_user_quiz_score_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE quiz_attempts ADD CONSTRAINT quiz_attempts_counts_valid CHECK (total_questions >= 1 AND correct_answers >= 0 AND correct_answers <= total_questions)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
