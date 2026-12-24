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
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('type', 32)->index();
            $table->text('prompt');
            $table->text('correct_answer')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'position']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE questions ADD CONSTRAINT questions_position_positive CHECK (position >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
