<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_plan_id')->constrained('study_plans')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials')->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->string('title', 180)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['study_plan_id', 'position']);
            $table->index(['study_plan_id', 'material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_items');
    }
};
