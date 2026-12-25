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
        Schema::create('daily_mission_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 140);
            $table->string('description', 500);
            $table->string('event_type', 40)->index();
            $table->unsignedSmallInteger('target_count')->default(1);
            $table->unsignedInteger('reward_points')->default(15);
            $table->string('icon_key', 60)->default('sparkles');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('daily_missions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('daily_mission_template_id')->constrained('daily_mission_templates')->restrictOnDelete();
            $table->date('mission_date');
            $table->unsignedSmallInteger('progress_count')->default(0);
            $table->unsignedSmallInteger('target_count');
            $table->unsignedInteger('points_awarded')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'mission_date', 'daily_mission_template_id'], 'daily_missions_user_date_template_unique');
            $table->index(['user_id', 'mission_date', 'completed_at'], 'daily_missions_user_date_status_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE daily_mission_templates ADD CONSTRAINT daily_mission_templates_bounds CHECK (target_count >= 1 AND reward_points >= 0)');
            DB::statement('ALTER TABLE daily_missions ADD CONSTRAINT daily_missions_bounds CHECK (target_count >= 1 AND progress_count >= 0 AND progress_count <= target_count AND points_awarded >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_missions');
        Schema::dropIfExists('daily_mission_templates');
    }
};
