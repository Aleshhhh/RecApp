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
        Schema::create('user_badges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
            $table->unsignedInteger('points_awarded')->default(0);
            $table->timestamp('awarded_at')->useCurrent();
            $table->timestamp('notified_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['user_id', 'badge_id']);
            $table->index(['user_id', 'awarded_at']);
            $table->index('badge_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE user_badges ADD CONSTRAINT user_badges_points_nonneg CHECK (points_awarded >= 0)');
            DB::statement('CREATE INDEX user_badges_unnotified_idx ON user_badges (user_id) WHERE notified_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_badges');
    }
};
