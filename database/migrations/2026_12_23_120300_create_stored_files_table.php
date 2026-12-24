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
        Schema::create('stored_files', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('uploader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 32)->default('s3');
            $table->string('storage_path', 512)->unique();
            $table->string('original_name', 255);
            $table->string('format', 16)->index();
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('page_count')->nullable();
            $table->string('sha256_hash', 64)->nullable()->index();
            $table->timestamps();

            $table->index(['uploader_id', 'created_at']);
            $table->index(['created_at', 'id'], 'stored_files_created_id_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE stored_files ADD CONSTRAINT stored_files_size_positive CHECK (size_bytes > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_files');
    }
};
