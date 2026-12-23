<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badge_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
            $table->string('event_type', 40)->index();
            $table->string('metric', 20)->default('count');
            $table->unsignedInteger('threshold');
            $table->timestamps();

            $table->unique(['badge_id', 'event_type', 'metric']);
            $table->index(['event_type', 'metric', 'threshold']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_rules');
    }
};
