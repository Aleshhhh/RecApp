<?php

declare(strict_types=1);

use App\Enums\GamificationEventType;
use App\Models\Badge;
use App\Models\BadgeRule;
use App\Models\GamificationTransaction;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use Carbon\CarbonImmutable;
use Database\Seeders\BadgeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('creates gamification models with expected casts, relations, and scopes', function (): void {
    $user = User::factory()->create();
    $activeBadge = Badge::factory()->create(['is_active' => true, 'points' => 30]);
    $inactiveBadge = Badge::factory()->inactive()->create();

    $rule = BadgeRule::factory()->streak(5)->create(['badge_id' => $activeBadge->id]);

    $unnotified = UserBadge::factory()->create([
        'user_id' => $user->id,
        'badge_id' => $activeBadge->id,
        'points_awarded' => 30,
    ]);
    $notified = UserBadge::factory()->notified()->create([
        'user_id' => $user->id,
        'badge_id' => $inactiveBadge->id,
        'points_awarded' => 10,
    ]);

    $counter = UserEventCounter::factory()->create([
        'user_id' => $user->id,
        'event_type' => GamificationEventType::FileCompleted,
        'count' => 4,
    ]);

    $tx = GamificationTransaction::query()->create([
        'user_id' => $user->id,
        'event_type' => GamificationEventType::FileCompleted,
        'deduplication_key' => 'study_plan_item:10',
        'points_awarded' => 15,
        'awarded_on' => '2026-12-23',
        'metadata' => ['study_plan_id' => 1],
        'occurred_at' => now(),
    ]);

    $freshBadge = Badge::query()->with(['rules', 'userBadges'])->findOrFail($activeBadge->id);

    expect(Badge::query()->active()->pluck('id')->all())->toBe([$activeBadge->id])
        ->and($freshBadge->rules)->toHaveCount(1)
        ->and($freshBadge->userBadges)->toHaveCount(1)
        ->and($rule->isStreakRule())->toBeTrue()
        ->and($rule->event_type)->toBe(GamificationEventType::Login)
        ->and($unnotified->awarded_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and(UserBadge::query()->unnotified()->pluck('id')->all())->toBe([$unnotified->id])
        ->and(UserBadge::query()->unnotified()->pluck('id')->all())->not->toContain($notified->id)
        ->and($counter->event_type)->toBe(GamificationEventType::FileCompleted)
        ->and($counter->last_event_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($tx->awarded_on)->toBeInstanceOf(CarbonImmutable::class)
        ->and($tx->metadata)->toBe(['study_plan_id' => 1])
        ->and($tx->user?->id)->toBe($user->id);
});

test('BadgeSeeder seeds exact 13 MVP badges and rules idempotently', function (): void {
    $this->seed(BadgeSeeder::class);
    $this->seed(BadgeSeeder::class);

    expect(Badge::query()->count())->toBe(13)
        ->and(BadgeRule::query()->count())->toBe(13);

    $expected = [
        'primo-passo' => [GamificationEventType::Login, BadgeRule::METRIC_COUNT, 1, 10],
        'costanza-5' => [GamificationEventType::Login, BadgeRule::METRIC_STREAK, 5, 25],
        'costanza-10' => [GamificationEventType::Login, BadgeRule::METRIC_STREAK, 10, 50],
        'costanza-20' => [GamificationEventType::Login, BadgeRule::METRIC_STREAK, 20, 100],
        'costanza-50' => [GamificationEventType::Login, BadgeRule::METRIC_STREAK, 50, 250],
        'costanza-100' => [GamificationEventType::Login, BadgeRule::METRIC_STREAK, 100, 500],
        'primo-contributo' => [GamificationEventType::MaterialUploaded, BadgeRule::METRIC_COUNT, 1, 20],
        'archivista' => [GamificationEventType::MaterialUploaded, BadgeRule::METRIC_COUNT, 10, 100],
        'curioso' => [GamificationEventType::ThreadPublished, BadgeRule::METRIC_COUNT, 1, 10],
        'collaboratore' => [GamificationEventType::ReplyPublished, BadgeRule::METRIC_COUNT, 5, 30],
        'tutor' => [GamificationEventType::ReplyMarkedCorrect, BadgeRule::METRIC_COUNT, 10, 150],
        'lettore-attivo' => [GamificationEventType::FileCompleted, BadgeRule::METRIC_COUNT, 5, 30],
        'maestro-del-ripasso' => [GamificationEventType::QuizCompleted, BadgeRule::METRIC_COUNT, 5, 50],
    ];

    $badges = Badge::query()->with('rules')->get()->keyBy('slug');

    foreach ($expected as $slug => [$eventType, $metric, $threshold, $points]) {
        $badge = $badges->get($slug);
        expect($badge)->not->toBeNull()
            ->and($badge?->points)->toBe($points)
            ->and($badge?->is_active)->toBeTrue()
            ->and($badge?->rules)->toHaveCount(1);

        $rule = $badge?->rules->first();
        expect($rule?->event_type)->toBe($eventType)
            ->and($rule?->metric)->toBe($metric)
            ->and($rule?->threshold)->toBe($threshold);
    }
});

test('enforces unique user_badge constraint at database level', function (): void {
    $user = User::factory()->create();
    $badge = Badge::factory()->create();

    UserBadge::factory()->create(['user_id' => $user->id, 'badge_id' => $badge->id]);

    expect(static fn () => UserBadge::factory()->create(['user_id' => $user->id, 'badge_id' => $badge->id]))
        ->toThrow(QueryException::class);
});

test('enforces unique user_event_counter constraint at database level', function (): void {
    $user = User::factory()->create();

    UserEventCounter::factory()->create(['user_id' => $user->id, 'event_type' => GamificationEventType::Login]);

    expect(static fn () => UserEventCounter::factory()->create(['user_id' => $user->id, 'event_type' => GamificationEventType::Login]))
        ->toThrow(QueryException::class);
});

test('enforces unique gamification transaction deduplication key at database level', function (): void {
    $user = User::factory()->create();

    GamificationTransaction::query()->create([
        'user_id' => $user->id,
        'event_type' => GamificationEventType::QuizCompleted,
        'deduplication_key' => 'quiz:42',
        'points_awarded' => 25,
        'awarded_on' => '2026-12-23',
        'occurred_at' => now(),
    ]);

    expect(static fn () => GamificationTransaction::query()->create([
        'user_id' => $user->id,
        'event_type' => GamificationEventType::QuizCompleted,
        'deduplication_key' => 'quiz:42',
        'points_awarded' => 25,
        'awarded_on' => '2026-12-23',
        'occurred_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('cascades deletion of user gamification records on GDPR user removal', function (): void {
    $user = User::factory()->create();
    $badge = Badge::factory()->create();

    UserBadge::factory()->create(['user_id' => $user->id, 'badge_id' => $badge->id]);
    UserEventCounter::factory()->create(['user_id' => $user->id, 'event_type' => GamificationEventType::Login]);
    GamificationTransaction::query()->create([
        'user_id' => $user->id,
        'event_type' => GamificationEventType::Login,
        'deduplication_key' => 'date:2026-12-23',
        'points_awarded' => 5,
        'awarded_on' => '2026-12-23',
        'occurred_at' => now(),
    ]);

    $user->delete();

    expect(UserBadge::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(UserEventCounter::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(GamificationTransaction::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(Badge::query()->find($badge->id))->not->toBeNull();
});
