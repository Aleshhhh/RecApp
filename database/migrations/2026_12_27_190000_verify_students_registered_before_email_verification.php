<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Accounts created before ADR-007 never received a confirmation link, so their
     * `email_verified_at` is null: they could not log in and the purge would hard-delete them.
     * Pending registrations are the only inactive accounts and must stay unverified.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->where('is_active', true)
            ->update(['email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        // Data backfill: the original nulls cannot be told apart and must not come back.
    }
};
