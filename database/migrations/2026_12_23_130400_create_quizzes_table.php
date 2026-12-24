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
        Schema::create('quizzes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_plan_item_id')->unique()->constrained('study_plan_items')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->decimal('pass_threshold_percent', 5, 2)->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE quizzes ADD CONSTRAINT quizzes_pass_threshold_range CHECK (pass_threshold_percent IS NULL OR (pass_threshold_percent >= 0 AND pass_threshold_percent <= 100))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
