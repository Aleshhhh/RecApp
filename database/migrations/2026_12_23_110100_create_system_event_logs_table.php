<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_event_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 100)->index();
            $table->string('level', 20)->default('info')->index();
            $table->text('description');
            $table->jsonb('context')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index('actor_user_id');
            $table->index(['event_type', 'level', 'id'], 'system_event_logs_filter_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_event_logs');
    }
};
