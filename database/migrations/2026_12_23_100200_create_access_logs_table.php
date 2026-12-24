<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 255)->index();
            $table->string('status', 20)->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index('user_id');
            $table->index(['status', 'created_at'], 'access_logs_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_logs');
    }
};
