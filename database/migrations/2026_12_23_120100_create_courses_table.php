<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('degree_program_id')->constrained('degree_programs')->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->string('name', 180);
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('credits')->default(6);
            $table->unsignedTinyInteger('year_of_study')->default(1)->index();
            $table->unsignedTinyInteger('semester')->default(1);
            $table->string('professor_name', 150)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['degree_program_id', 'year_of_study']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
