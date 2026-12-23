<?php

declare(strict_types=1);

use App\Contracts\SystemParameterContract;
use App\Models\SystemEventLog;
use App\Models\SystemParameter;
use App\Models\User;
use App\Services\Admin\SystemParameterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('SystemParameterService returns defaults when parameter does not exist and caches the miss', function (): void {
    $service = app()->make(SystemParameterContract::class);

    expect($service->get('missing.key', 'fallback'))->toBe('fallback')
        ->and($service->getInt('missing.int', 42))->toBe(42)
        ->and($service->getFloat('missing.float', 75.5))->toBe(75.5)
        ->and($service->getBool('missing.bool', true))->toBeTrue()
        ->and($service->getString('missing.string', 'default'))->toBe('default');
});

test('SystemParameterService persists typed values atomically, writes SystemEventLog and refreshes cache', function (): void {
    $admin = User::factory()->admin()->create();
    /** @var SystemParameterService $service */
    $service = app()->make(SystemParameterContract::class);

    $service->set('upload.max_file_size_mb', 100, $admin->id);
    $service->set('study_plans.quiz_pass_threshold_percent', 75.0, $admin->id);
    $service->set('maintenance.read_only', false, $admin->id);
    $service->set('platform.support_email', 'supporto@poliba.it', $admin->id);
    $service->set('gamification.streak_bonuses', ['5' => 25, '10' => 50], $admin->id);

    expect($service->getInt('upload.max_file_size_mb', 50))->toBe(100)
        ->and($service->getFloat('study_plans.quiz_pass_threshold_percent', 60.0))->toBe(75.0)
        ->and($service->getBool('maintenance.read_only', true))->toBeFalse()
        ->and($service->getString('platform.support_email', ''))->toBe('supporto@poliba.it')
        ->and($service->get('gamification.streak_bonuses'))->toBe(['5' => 25, '10' => 50]);

    expect(SystemParameter::query()->count())->toBe(5)
        ->and(SystemEventLog::query()->ofType('system_parameter.updated')->count())->toBe(5);

    $updatedParam = SystemParameter::query()->with('updatedBy')->where('key', 'upload.max_file_size_mb')->firstOrFail();
    expect($updatedParam->updatedBy?->id)->toBe($admin->id);

    $service->set('upload.max_file_size_mb', 150, $admin->id);
    expect($service->getInt('upload.max_file_size_mb', 50))->toBe(150);

    $latestLog = SystemEventLog::query()->latest('id')->firstOrFail();
    expect($latestLog->context)->toMatchArray([
        'key' => 'upload.max_file_size_mb',
        'old_value' => '100',
        'new_value' => '150',
    ]);
});

test('SystemParameterService serves subsequent reads from cache without hitting the database and supports forget', function (): void {
    /** @var SystemParameterService $service */
    $service = app()->make(SystemParameterContract::class);
    $service->set('upload.daily_quota_per_student', 10);

    DB::enableQueryLog();
    DB::flushQueryLog();

    expect($service->getInt('upload.daily_quota_per_student', 1))->toBe(10);
    expect(DB::getQueryLog())->toBeEmpty();

    $service->forget('upload.daily_quota_per_student');
    expect(Cache::has($service->cacheKey('upload.daily_quota_per_student')))->toBeFalse();

    expect($service->getInt('upload.daily_quota_per_student', 1))->toBe(10);
    expect(DB::getQueryLog())->toHaveCount(1);
});

test('SystemParameterService fails fast on type mismatches and invalid keys or values', function (): void {
    /** @var SystemParameterService $service */
    $service = app()->make(SystemParameterContract::class);
    $service->set('sample.string_param', 'testo');

    expect(fn () => $service->getInt('sample.string_param', 0))
        ->toThrow(UnexpectedValueException::class);

    expect(fn () => $service->getFloat('sample.string_param', 0.0))
        ->toThrow(UnexpectedValueException::class);

    expect(fn () => $service->getBool('sample.string_param', false))
        ->toThrow(UnexpectedValueException::class);

    expect(fn () => $service->set('   ', 'value'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->set('sample.invalid', new stdClass))
        ->toThrow(InvalidArgumentException::class);
});

test('SystemEventLog preserves audit records when actor user is deleted and filters by level', function (): void {
    $admin = User::factory()->admin()->create();
    $log = SystemEventLog::factory()->create([
        'actor_user_id' => $admin->id,
        'event_type' => 'security.alert',
        'level' => 'warning',
    ]);

    expect(SystemEventLog::query()->level('warning')->count())->toBe(1);

    $admin->delete();

    expect($log->fresh()?->actor_user_id)->toBeNull();
});
