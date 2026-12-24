<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gamification_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->string('deduplication_key', 120);
            $table->unsignedInteger('points_awarded')->default(0);
            $table->date('awarded_on');
            $table->jsonb('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->unique(['user_id', 'event_type', 'deduplication_key'], 'gamification_tx_user_event_dedup_unique');
            $table->index(['user_id', 'event_type', 'awarded_on'], 'gamification_tx_daily_cap_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gamification_transactions');
    }
};
