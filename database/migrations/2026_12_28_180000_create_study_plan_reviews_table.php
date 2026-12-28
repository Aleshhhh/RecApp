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
        Schema::create('study_plan_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_plan_id')->constrained('study_plans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['study_plan_id', 'user_id']);
            $table->index(['study_plan_id', 'rating']);
            $table->index(['study_plan_id', 'created_at']);
            $table->index('user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE study_plan_reviews ADD CONSTRAINT study_plan_reviews_rating_bounds CHECK (rating IS NULL OR (rating >= 1 AND rating <= 5))');
            DB::statement('ALTER TABLE study_plan_reviews ADD CONSTRAINT study_plan_reviews_content_present CHECK (rating IS NOT NULL OR (comment IS NOT NULL AND length(trim(comment)) > 0))');

            DB::statement(<<<'SQL'
                CREATE OR REPLACE VIEW v_study_plan_rating_stats AS
                SELECT
                    study_plan_id,
                    COUNT(*)::int AS reviews_count,
                    COUNT(rating)::int AS ratings_count,
                    ROUND(AVG(rating)::numeric, 2) AS average_rating
                FROM study_plan_reviews
                GROUP BY study_plan_id
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP VIEW IF EXISTS v_study_plan_rating_stats');
        }

        Schema::dropIfExists('study_plan_reviews');
    }
};
