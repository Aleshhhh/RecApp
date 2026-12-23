<?php

declare(strict_types=1);

use App\Contracts\SystemParameterContract;
use App\Enums\UserRole;
use App\Models\SystemParameter;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('AdminUserSeeder creates the pre-configured active Admin account idempotently', function (): void {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    $adminEmail = config('recapp.admin.email');
    $adminPassword = config('recapp.admin.password');

    expect(User::query()->where('role', UserRole::Admin->value)->count())->toBe(1);

    $admin = User::query()->where('email', $adminEmail)->firstOrFail();

    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(is_string($adminPassword) && Hash::check($adminPassword, $admin->password))->toBeTrue();
});

test('SystemParameterSeeder seeds RNF-7.1 defaults without overwriting runtime admin customizations', function (): void {
    $this->seed(SystemParameterSeeder::class);

    $service = app()->make(SystemParameterContract::class);

    expect($service->getInt('upload.max_file_size_mb', 0))->toBe(100)
        ->and($service->getInt('upload.daily_quota_per_student', 0))->toBe(10)
        ->and($service->getFloat('study_plans.quiz_pass_threshold_percent', 0.0))->toBe(75.0)
        ->and($service->getInt('gamification.points.login', 0))->toBe(5)
        ->and($service->getInt('gamification.points.material_uploaded', 0))->toBe(20)
        ->and($service->getInt('gamification.points.reply_marked_correct', 0))->toBe(30)
        ->and($service->get('gamification.streak_bonuses'))->toBe([
            '5' => 25,
            '10' => 50,
            '20' => 100,
            '50' => 250,
            '100' => 500,
        ]);

    $service->set('upload.max_file_size_mb', 200);

    $this->seed(SystemParameterSeeder::class);

    expect($service->getInt('upload.max_file_size_mb', 0))->toBe(200)
        ->and(SystemParameter::query()->count())->toBe(count((array) config('recapp.default_system_parameters')));
});

test('DatabaseSeeder runs both AdminUserSeeder and SystemParameterSeeder cleanly', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('role', UserRole::Admin->value)->count())->toBe(1)
        ->and(SystemParameter::query()->count())->toBe(count((array) config('recapp.default_system_parameters')));
});
