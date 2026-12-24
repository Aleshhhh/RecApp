<?php

declare(strict_types=1);

use App\Enums\ThreadStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('stored_file_id')->nullable()->constrained('stored_files')->nullOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->string('status', 20)->default(ThreadStatus::Open->value)->index();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'status', 'created_at']);
            $table->index(['course_id', 'created_at', 'id'], 'threads_course_created_idx');
            $table->index('author_id');
            $table->index('stored_file_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE threads ADD CONSTRAINT threads_views_count_nonneg CHECK (views_count >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('threads');
    }
};
