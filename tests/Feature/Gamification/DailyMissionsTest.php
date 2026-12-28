<?php

declare(strict_types=1);

use App\Events\MaterialUploaded;
use App\Events\QuizCompleted;
use App\Events\ReplyCreated;
use App\Events\StudyFileCompleted;
use App\Events\ThreadCreated;
use App\Models\DailyMission;
use App\Models\DailyMissionTemplate;
use App\Models\User;
use App\Services\Gamification\DailyMissionService;
use App\Services\Gamification\GamificationEngineService;
use App\Services\Gamification\GamificationResult;
use Carbon\CarbonImmutable;
use Database\Seeders\DailyMissionTemplateSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('DailyMissionTemplateSeeder is idempotent and seeds 6 Italian templates', function (): void {
    $this->seed(DailyMissionTemplateSeeder::class);
    $this->seed(DailyMissionTemplateSeeder::class);

    expect(DailyMissionTemplate::query()->count())->toBe(6)
        ->and(DailyMissionTemplate::query()->active()->count())->toBe(6);
});

test('assign command assigns 3 daily missions idempotently to active students only and validates date', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $this->seed(DailyMissionTemplateSeeder::class);

    $student = User::factory()->create();
    $inactiveStudent = User::factory()->inactive()->create();
    $admin = User::factory()->admin()->create();

    $this->artisan('gamification:assign-daily-missions', ['--date' => '2026-12-25'])
        ->assertSuccessful();

    // Idempotent second run
    $this->artisan('gamification:assign-daily-missions', ['--date' => '2026-12-25'])
        ->assertSuccessful();

    expect(DailyMission::query()->where('user_id', $student->id)->whereDate('mission_date', '2026-12-25')->count())->toBe(3)
        ->and(DailyMission::query()->where('user_id', $inactiveStudent->id)->count())->toBe(0)
        ->and(DailyMission::query()->where('user_id', $admin->id)->count())->toBe(0);

    // Invalid date fails manifestly
    $this->artisan('gamification:assign-daily-missions', ['--date' => '25-12-2026'])
        ->assertFailed();
    $this->artisan('gamification:assign-daily-missions', ['--date' => '2026-02-30'])
        ->assertFailed();
});

test('scheduler registers gamification:assign-daily-missions daily at 00:00 Europe/Rome', function (): void {
    $events = app(Schedule::class)->events();

    $matching = array_values(array_filter(
        $events,
        static fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'gamification:assign-daily-missions'),
    ));

    expect($matching)->toHaveCount(1)
        ->and($matching[0]->expression)->toBe('0 0 * * *')
        ->and($matching[0]->timezone)->toBe('Europe/Rome');
});

test('events progress daily missions and award mission rewards and all-completed bonus atomically once', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $this->seed(DailyMissionTemplateSeeder::class);

    $student = User::factory()->create(['total_points' => 0]);
    $occurredAt = CarbonImmutable::create(2026, 12, 25, 10, 0, 0, 'Europe/Rome');

    $service = app(DailyMissionService::class);
    $assigned = $service->ensureAssignedForUser($student, $occurredAt);
    expect($assigned)->toHaveCount(3);

    $engine = app(GamificationEngineService::class);

    $expectedMissionPoints = 0;
    $lastResult = null;
    $seq = 1;

    foreach ($assigned as $mission) {
        $template = $mission->template;
        expect($template)->not->toBeNull();
        $expectedMissionPoints += $template->reward_points;

        for ($step = 0; $step < $mission->target_count; $step++) {
            $eventId = $seq++;
            $lastResult = match ($template->event_type->value) {
                'file_completed' => $engine->handleStudyFileCompleted(new StudyFileCompleted($student->id, 1, $eventId, $occurredAt)),
                'quiz_completed' => $engine->handleQuizCompleted(new QuizCompleted($student->id, 1, $eventId, $eventId, 90.0, true, $occurredAt)),
                'reply_published' => $engine->handleReplyCreated(new ReplyCreated($eventId, 1, $student->id + 99, $student->id, $occurredAt)),
                'thread_published' => $engine->handleThreadCreated(new ThreadCreated($eventId, 1, $student->id, $occurredAt)),
                'material_uploaded' => $engine->handleMaterialUploaded(new MaterialUploaded($eventId, 1, $student->id, $occurredAt)),
                default => null,
            };
        }
    }

    expect($lastResult)->not->toBeNull();

    $summary = $service->summaryForUser($student, $occurredAt);
    expect($summary['all_completed'])->toBeTrue()
        ->and($summary['completed_count'])->toBe(3);

    $bonus = 25;
    $totalMissionPointsAwarded = (int) DailyMission::query()
        ->where('user_id', $student->id)
        ->sum('points_awarded');

    expect($totalMissionPointsAwarded)->toBe($expectedMissionPoints);

    // Extra event after all missions are completed must NOT award bonus again
    $extraResult = $engine->handleStudyFileCompleted(new StudyFileCompleted($student->id, 1, 9999, $occurredAt));
    expect($extraResult->missionPoints)->toBe(0)
        ->and($extraResult->completedMissions)->toBe([]);

    // Confirm last completing result contained the bonus
    expect($lastResult->missionPoints)->toBeGreaterThanOrEqual($bonus);
});

test('badges, dashboard, and /missions/daily endpoints expose today daily missions', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $this->seed(DailyMissionTemplateSeeder::class);

    $student = User::factory()->create();

    $this->actingAs($student)
        ->getJson(route('gamification.daily-missions'))
        ->assertOk()
        ->assertJsonPath('total_count', 3)
        ->assertJsonPath('completed_count', 0)
        ->assertJsonPath('all_completed', false)
        ->assertJsonCount(3, 'missions');

    $this->actingAs($student)
        ->get(route('gamification.badges'))
        ->assertOk()
        ->assertSee('Missioni giornaliere di oggi');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Missioni di oggi');

    $this->actingAs($student)
        ->getJson(route('dashboard'))
        ->assertOk()
        ->assertJsonPath('daily_missions.total_count', 3);

    $this->actingAs($student)
        ->getJson(route('gamification.badges'))
        ->assertOk()
        ->assertJsonPath('daily_missions.total_count', 3);
});

test('passing a due review moves the quiz mission but never pays the quiz twice', function (): void {
    $this->seed(SystemParameterSeeder::class);
    $this->seed(DailyMissionTemplateSeeder::class);
    DailyMissionTemplate::query()->where('slug', '!=', 'pass-quiz')->update(['is_active' => false]);

    $student = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $pass = static fn (string $at, bool $isDueReview): GamificationResult => $engine->handleQuizCompleted(
        new QuizCompleted($student->id, 1, 7, 1, 100.0, true, CarbonImmutable::parse($at, 'Europe/Rome'), $isDueReview),
    );
    $reward = (int) DailyMissionTemplate::query()->where('slug', 'pass-quiz')->value('reward_points');

    $first = $pass('2026-12-01 10:00', false);
    expect($first->basePoints)->toBe(25)->and($first->missionPoints)->toBe($reward + 25);

    $again = $pass('2026-12-02 10:00', false);
    expect($again->awarded)->toBeFalse()->and($again->missionPoints)->toBe(0);

    $before = $student->refresh()->total_points;
    $review = $pass('2026-12-04 10:00', true);
    expect($review->basePoints)->toBe(0)
        ->and($review->completedMissions)->toHaveCount(1)
        ->and($review->missionPoints)->toBe($reward + 25)
        ->and($student->refresh()->total_points)->toBe($before + $reward + 25);

    expect($pass('2026-12-04 11:00', true)->missionPoints)->toBe(0)
        ->and($student->refresh()->total_points)->toBe($before + $reward + 25);
});
