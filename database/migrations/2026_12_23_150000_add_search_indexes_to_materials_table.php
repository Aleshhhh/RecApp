<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table): void {
            $table->index(['course_id', 'author_id'], 'materials_course_author_idx');
            $table->index(['course_id', 'type', 'academic_year', 'created_at'], 'materials_course_type_year_created_idx');
            $table->index(['course_id', 'download_count'], 'materials_course_downloads_idx');
            $table->index('created_at', 'materials_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table): void {
            $table->dropIndex('materials_course_author_idx');
            $table->dropIndex('materials_course_type_year_created_idx');
            $table->dropIndex('materials_course_downloads_idx');
            $table->dropIndex('materials_created_at_idx');
        });
    }
};
