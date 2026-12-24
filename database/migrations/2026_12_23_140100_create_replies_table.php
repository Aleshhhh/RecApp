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
        Schema::create('replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('threads')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('stored_file_id')->nullable()->constrained('stored_files')->nullOnDelete();
            $table->text('body');
            $table->boolean('is_correct')->default(false)->index();
            $table->timestamp('marked_correct_at')->nullable();
            $table->timestamps();

            $table->index(['thread_id', 'created_at']);
            $table->index(['thread_id', 'is_correct', 'created_at', 'id'], 'replies_thread_order_idx');
            $table->index('author_id');
            $table->index('stored_file_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX replies_one_correct_per_thread_idx ON replies (thread_id) WHERE is_correct = true');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('replies');
    }
};
