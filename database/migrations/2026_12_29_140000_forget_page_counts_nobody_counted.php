<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Until now only the demo data had a number here, and it was invented. The real one is counted when a plan opens
     * the file (ADR-025).
     */
    public function up(): void
    {
        DB::table('stored_files')->update(['page_count' => null]);
    }

    public function down(): void {}
};
