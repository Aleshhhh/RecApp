<?php

declare(strict_types=1);

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 60)->unique()->after('name');
            $table->string('role', 20)->default(UserRole::Student->value)->index()->after('email');
            $table->boolean('is_active')->default(true)->index()->after('role');
            $table->unsignedInteger('total_points')->default(0)->index()->after('is_active');
            $table->unsignedInteger('current_streak')->default(0)->after('total_points');
            $table->unsignedInteger('longest_streak')->default(0)->after('current_streak');
            $table->date('last_login_date')->nullable()->after('longest_streak');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'username',
                'role',
                'is_active',
                'total_points',
                'current_streak',
                'longest_streak',
                'last_login_date',
            ]);
        });
    }
};
