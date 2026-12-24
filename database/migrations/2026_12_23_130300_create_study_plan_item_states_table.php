<?php

declare(strict_types=1);

use App\Enums\StudyItemStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plan_item_states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_plan_progress_id')->constrained('study_plan_progresses')->cascadeOnDelete();
            $table->foreignId('study_plan_item_id')->constrained('study_plan_items')->cascadeOnDelete();
            $table->string('status', 20)->default(StudyItemStatus::Locked->value)->index();
            $table->unsignedInteger('last_page_viewed')->default(0);
            $table->unsignedInteger('consecutive_quiz_passes')->default(0);
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('next_review_date')->nullable()->index();
            $table->timestamps();

            $table->unique(['study_plan_progress_id', 'study_plan_item_id'], 'study_plan_item_states_progress_item_unique');
            $table->index(['study_plan_progress_id', 'status']);
            $table->index('study_plan_item_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE study_plan_item_states ADD CONSTRAINT study_plan_item_states_counters_nonneg CHECK (last_page_viewed >= 0 AND consecutive_quiz_passes >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_item_states');
    }
};
