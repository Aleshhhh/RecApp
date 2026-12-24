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
        Schema::create('question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('label', 500);
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->unique(['question_id', 'position']);
            $table->index('question_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE question_options ADD CONSTRAINT question_options_position_positive CHECK (position >= 1)');
            DB::statement('CREATE UNIQUE INDEX question_options_one_correct_per_question_idx ON question_options (question_id) WHERE is_correct = true');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
