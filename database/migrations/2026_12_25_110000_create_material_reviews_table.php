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
        Schema::create('material_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'user_id']);
            $table->index(['material_id', 'rating']);
            $table->index(['material_id', 'created_at']);
            $table->index('user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE material_reviews ADD CONSTRAINT material_reviews_rating_bounds CHECK (rating >= 1 AND rating <= 5)');

            DB::statement(<<<'SQL'
                CREATE OR REPLACE VIEW v_material_rating_stats AS
                SELECT
                    material_id,
                    COUNT(*)::int AS reviews_count,
                    ROUND(AVG(rating)::numeric, 2) AS average_rating
                FROM material_reviews
                GROUP BY material_id
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP VIEW IF EXISTS v_material_rating_stats');
        }

        Schema::dropIfExists('material_reviews');
    }
};
