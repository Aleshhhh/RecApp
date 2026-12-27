<?php

declare(strict_types=1);

use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Gamification\LeaderboardService;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SystemParameterSeeder::class);
    $this->seed(BadgeSeeder::class);
});

function romeStudent(string $lastLogin, int $streak): User
{
    return User::factory()->create([
        'current_streak' => $streak,
        'longest_streak' => $streak,
        'last_login_date' => $lastLogin,
    ]);
}

test('the first page visit after midnight in Rome counts as that day access and is already shown', function (): void {
    $student = romeStudent('2026-12-10', 3);

    $this->travelTo('2026-12-10T22:55:00Z'); // 23:55 in Rome, still Dec 10
    $this->actingAs($student)->get(route('gamification.badges'))->assertOk();
    expect($student->refresh()->current_streak)->toBe(3)
        ->and($student->total_points)->toBe(0);

    $this->travelTo('2026-12-10T23:05:00Z'); // 00:05 in Rome, Dec 11
    $this->actingAs($student)->get(route('gamification.badges'))
        ->assertOk()
        ->assertViewHas('user', static fn (User $user): bool => $user->current_streak === 4);

    $points = $student->refresh()->total_points;
    $this->actingAs($student)->get(route('gamification.badges'))->assertOk();

    expect($student->refresh()->current_streak)->toBe(4)
        ->and($student->total_points)->toBe($points)
        ->and($student->last_login_date?->toDateString())->toBe('2026-12-11')
        ->and(SystemEventLog::query()->where('event_type', 'identity.user_logged_in')->exists())->toBeFalse();
});

test('a badge unlocked by the daily access is announced on that page only', function (): void {
    $student = User::factory()->create();

    $this->actingAs($student)->get(route('gamification.badges'))
        ->assertOk()
        ->assertSee('Primo Passo (+10 pt)')
        ->assertSessionMissing('badge_unlocked');
});

test('JSON and non-GET requests and admins do not count as a daily access', function (): void {
    $student = romeStudent('2026-12-10', 3);
    $admin = User::factory()->admin()->create();
    $this->travelTo('2026-12-11T10:00:00Z');

    $this->actingAs($student)->getJson(route('gamification.badges'))->assertOk();
    $this->actingAs($student)->get(route('gamification.badges'), ['Accept' => '*/*'])->assertOk();
    $this->actingAs($student)->post(route('gamification.badges'))->assertStatus(405);
    $this->actingAs($admin)->get(route('gamification.leaderboard'))->assertOk();

    expect($student->refresh()->last_login_date?->toDateString())->toBe('2026-12-10')
        ->and($admin->refresh()->last_login_date)->toBeNull();
});

test('a streak older than yesterday reads as 0 on the leaderboard', function (): void {
    $alive = romeStudent('2026-12-10', 7);
    $broken = romeStudent('2026-12-09', 9);
    $this->travelTo('2026-12-10T23:30:00Z'); // 00:30 in Rome, Dec 11

    $streaks = array_column(app(LeaderboardService::class)->generalLeaderboard(), 'current_streak', 'user_id');

    expect($streaks[$alive->id])->toBe(7)
        ->and($streaks[$broken->id])->toBe(0)
        ->and($broken->refresh()->current_streak)->toBe(9);
});
