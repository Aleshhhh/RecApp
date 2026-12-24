<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('degree_program_id')->nullable()->constrained('degree_programs')->nullOnDelete();
            $table->string('matriculation_number', 32)->nullable()->unique();
            $table->unsignedSmallInteger('enrollment_year')->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();

            $table->index('degree_program_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
