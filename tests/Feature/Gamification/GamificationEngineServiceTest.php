<?php

declare(strict_types=1);

use App\Enums\GamificationEventType;
use App\Events\MaterialUploaded;
use App\Events\QuizCompleted;
use App\Events\ReplyCreated;
use App\Events\ReplyMarkedCorrect;
use App\Events\StudyFileCompleted;
use App\Events\ThreadCreated;
use App\Events\UserLoggedIn;
use App\Models\Badge;
use App\Models\BadgeRule;
use App\Models\Material;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\StudyPlanItem;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use App\Services\Admin\SystemParameterService;
use App\Services\Gamification\GamificationEngineService;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SystemParameterSeeder::class);
    $this->seed(BadgeSeeder::class);
});

test('UserLoggedIn awards points and Primo Passo once per Europe/Rome calendar day', function (): void {
    $student = User::factory()->create();
    $engine = app(GamificationEngineService::class);

    $first = $engine->handleUserLoggedIn(new UserLoggedIn(
        userId: $student->id,
        occurredAt: new DateTimeImmutable('2026-12-23T22:30:00Z'), // 23:30 Europe/Rome on Dec 23
    ));

    $secondSameRomeDay = $engine->handleUserLoggedIn(new UserLoggedIn(
        userId: $student->id,
        occurredAt: new DateTimeImmutable('2026-12-23T22:55:00Z'), // 23:55 Europe/Rome on Dec 23
    ));

    $nextRomeDay = $engine->handleUserLoggedIn(new UserLoggedIn(
        userId: $student->id,
        occurredAt: new DateTimeImmutable('2026-12-23T23:05:00Z'), // 00:05 Europe/Rome on Dec 24
    ));

    $student->refresh();

    expect($first->awarded)->toBeTrue()
        ->and($first->basePoints)->toBe(5)
        ->and($first->badgePoints)->toBe(10)
        ->and($first->totalPointsAwarded)->toBe(15)
        ->and($first->currentStreak)->toBe(1)
        ->and($first->longestStreak)->toBe(1)
        ->and($first->unlockedBadges)->toHaveCount(1)
        ->and($first->unlockedBadges[0]['slug'])->toBe('primo-passo')
        ->and($secondSameRomeDay->awarded)->toBeFalse()
        ->and($secondSameRomeDay->reason)->toBe('already_awarded')
        ->and($nextRomeDay->awarded)->toBeTrue()
        ->and($nextRomeDay->currentStreak)->toBe(2)
        ->and($nextRomeDay->longestStreak)->toBe(2)
        ->and($student->total_points)->toBe(20)
        ->and($student->current_streak)->toBe(2)
        ->and($student->longest_streak)->toBe(2);
});

test('consecutive 5-day streak unlocks Costanza 5 without double crediting and preserves longest streak after reset', function (): void {
    $student = User::factory()->create();
    $engine = app(GamificationEngineService::class);

    $results = [];

    for ($day = 1; $day <= 5; $day++) {
        $results[$day] = $engine->handleUserLoggedIn(new UserLoggedIn(
            userId: $student->id,
            occurredAt: new DateTimeImmutable(sprintf('2026-12-%02dT10:00:00+01:00', $day)),
        ));
    }

    expect($results[5]->currentStreak)->toBe(5)
        ->and($results[5]->longestStreak)->toBe(5)
        ->and($results[5]->basePoints)->toBe(5)
        ->and($results[5]->badgePoints)->toBe(25)
        ->and($results[5]->streakBonusPoints)->toBe(0)
        ->and($results[5]->unlockedBadges)->toHaveCount(1)
        ->and($results[5]->unlockedBadges[0]['slug'])->toBe('costanza-5');

    // Missing day 6 resets streak to 1 while preserving longest_streak = 5
    $afterBreak = $engine->handleUserLoggedIn(new UserLoggedIn(
        userId: $student->id,
        occurredAt: new DateTimeImmutable('2026-12-07T10:00:00+01:00'),
    ));

    expect($afterBreak->currentStreak)->toBe(1)
        ->and($afterBreak->longestStreak)->toBe(5);

    // Re-reaching 5 consecutive days does not duplicate Costanza 5 or streak bonus
    $secondRunDay5 = null;
    for ($day = 8; $day <= 11; $day++) {
        $secondRunDay5 = $engine->handleUserLoggedIn(new UserLoggedIn(
            userId: $student->id,
            occurredAt: new DateTimeImmutable(sprintf('2026-12-%02dT10:00:00+01:00', $day)),
        ));
    }

    expect($secondRunDay5)->not->toBeNull()
        ->and($secondRunDay5?->currentStreak)->toBe(5)
        ->and($secondRunDay5?->badgePoints)->toBe(0)
        ->and($secondRunDay5?->streakBonusPoints)->toBe(0)
        ->and($secondRunDay5?->unlockedBadges)->toBe([])
        ->and(UserBadge::query()->where('user_id', $student->id)->count())->toBe(2);
});

test('reads configurable points, daily caps, streak bonuses, and quiz threshold from SystemParameterService', function (): void {
    $admin = User::factory()->admin()->create();
    $student = User::factory()->create();
    $params = app(SystemParameterService::class);
    $engine = app(GamificationEngineService::class);

    $params->set('gamification.points.material_uploaded', 50, $admin->id);
    $params->set('gamification.daily_cap.material_uploaded', 1, $admin->id);
    $params->set('gamification.streak_bonuses', ['5' => 77], $admin->id);
    $params->set('study_plans.quiz_pass_threshold_percent', 80.0, $admin->id);

    $upload1 = $engine->handleMaterialUploaded(new MaterialUploaded(1, 1, $student->id, new DateTimeImmutable('2026-12-20T12:00:00+01:00')));
    $upload2 = $engine->handleMaterialUploaded(new MaterialUploaded(2, 1, $student->id, new DateTimeImmutable('2026-12-20T13:00:00+01:00')));

    expect($upload1->basePoints)->toBe(50)
        ->and($upload2->awarded)->toBeFalse()
        ->and($upload2->reason)->toBe('daily_cap_reached');

    $belowNewThreshold = $engine->handleQuizCompleted(new QuizCompleted($student->id, 1, 1, 1, 78.0, true, new DateTimeImmutable('2026-12-20T14:00:00+01:00')));
    expect($belowNewThreshold->awarded)->toBeFalse()
        ->and($belowNewThreshold->reason)->toBe('below_threshold');

    $day5 = null;
    for ($day = 1; $day <= 5; $day++) {
        $day5 = $engine->handleUserLoggedIn(new UserLoggedIn($student->id, new DateTimeImmutable(sprintf('2026-12-%02dT09:00:00+01:00', $day))));
    }

    expect($day5?->badgePoints)->toBe(77)
        ->and($day5?->unlockedBadges[0]['points'])->toBe(77);
});

test('MaterialUploaded enforces deduplication, daily cap of 5, Primo Contributo, and Archivista at 10', function (): void {
    $student = User::factory()->create();
    $engine = app(GamificationEngineService::class);

    $first = $engine->handleMaterialUploaded(new MaterialUploaded(101, 1, $student->id, new DateTimeImmutable('2026-12-10T10:00:00+01:00')));
    $duplicate = $engine->handleMaterialUploaded(new MaterialUploaded(101, 1, $student->id, new DateTimeImmutable('2026-12-10T10:05:00+01:00')));

    expect($first->basePoints)->toBe(20)
        ->and($first->unlockedBadges[0]['slug'])->toBe('primo-contributo')
        ->and($duplicate->awarded)->toBeFalse()
        ->and($duplicate->reason)->toBe('already_awarded');

    for ($i = 102; $i <= 105; $i++) {
        expect($engine->handleMaterialUploaded(new MaterialUploaded($i, 1, $student->id, new DateTimeImmutable('2026-12-10T11:00:00+01:00')))->awarded)->toBeTrue();
    }

    $sixthSameDay = $engine->handleMaterialUploaded(new MaterialUploaded(106, 1, $student->id, new DateTimeImmutable('2026-12-10T12:00:00+01:00')));
    expect($sixthSameDay->awarded)->toBeFalse()
        ->and($sixthSameDay->reason)->toBe('daily_cap_reached');

    $last = null;
    for ($i = 106; $i <= 110; $i++) {
        $last = $engine->handleMaterialUploaded(new MaterialUploaded($i, 1, $student->id, new DateTimeImmutable('2026-12-11T10:00:00+01:00')));
    }

    expect($last?->unlockedBadges)->toHaveCount(1)
        ->and($last?->unlockedBadges[0]['slug'])->toBe('archivista')
        ->and($last?->unlockedBadges[0]['points'])->toBe(100)
        ->and($student->refresh()->total_points)->toBe((10 * 20) + 20 + 100);
});

test('ThreadCreated enforces daily cap of 3 and unlocks Curioso', function (): void {
    $student = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-15T10:00:00+01:00');

    $first = $engine->handleThreadCreated(new ThreadCreated(1, 1, $student->id, $at));
    expect($first->basePoints)->toBe(5)
        ->and($first->unlockedBadges[0]['slug'])->toBe('curioso');

    expect($engine->handleThreadCreated(new ThreadCreated(2, 1, $student->id, $at))->awarded)->toBeTrue()
        ->and($engine->handleThreadCreated(new ThreadCreated(3, 1, $student->id, $at))->awarded)->toBeTrue();

    $fourth = $engine->handleThreadCreated(new ThreadCreated(4, 1, $student->id, $at));
    expect($fourth->awarded)->toBeFalse()
        ->and($fourth->reason)->toBe('daily_cap_reached');
});

test('ReplyCreated and ReplyMarkedCorrect block self interactions and unlock Collaboratore and Tutor', function (): void {
    $threadAuthor = User::factory()->create();
    $helper = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-16T10:00:00+01:00');

    $selfReply = $engine->handleReplyCreated(new ReplyCreated(1, 10, $threadAuthor->id, $threadAuthor->id, $at));
    $selfCorrect = $engine->handleReplyMarkedCorrect(new ReplyMarkedCorrect(1, 10, $threadAuthor->id, $threadAuthor->id, $at));

    expect($selfReply->awarded)->toBeFalse()
        ->and($selfReply->reason)->toBe('self_interaction')
        ->and($selfCorrect->awarded)->toBeFalse()
        ->and($selfCorrect->reason)->toBe('self_interaction')
        ->and(UserEventCounter::query()->where('user_id', $threadAuthor->id)->exists())->toBeFalse();

    $fifthReply = null;
    for ($i = 1; $i <= 5; $i++) {
        $fifthReply = $engine->handleReplyCreated(new ReplyCreated($i + 10, 20 + $i, $threadAuthor->id, $helper->id, $at));
    }

    expect($fifthReply?->basePoints)->toBe(10)
        ->and($fifthReply?->unlockedBadges[0]['slug'])->toBe('collaboratore');

    $dupCorrect = $engine->handleReplyMarkedCorrect(new ReplyMarkedCorrect(11, 21, $threadAuthor->id, $helper->id, $at));
    $dupCorrectAgain = $engine->handleReplyMarkedCorrect(new ReplyMarkedCorrect(11, 21, $threadAuthor->id, $helper->id, $at));

    expect($dupCorrect->basePoints)->toBe(30)
        ->and($dupCorrectAgain->awarded)->toBeFalse()
        ->and($dupCorrectAgain->reason)->toBe('already_awarded');

    $tenthCorrect = null;
    for ($i = 2; $i <= 10; $i++) {
        $tenthCorrect = $engine->handleReplyMarkedCorrect(new ReplyMarkedCorrect(10 + $i, 20 + $i, $threadAuthor->id, $helper->id, $at));
    }

    expect($tenthCorrect?->unlockedBadges[0]['slug'])->toBe('tutor')
        ->and($tenthCorrect?->unlockedBadges[0]['points'])->toBe(150);
});

test('StudyFileCompleted and QuizCompleted deduplicate per item/quiz, enforce pass threshold, and unlock badges', function (): void {
    $student = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-17T10:00:00+01:00');

    $firstFile = $engine->handleStudyFileCompleted(new StudyFileCompleted($student->id, 1, 100, $at));
    $dupFile = $engine->handleStudyFileCompleted(new StudyFileCompleted($student->id, 1, 100, $at));

    expect($firstFile->basePoints)->toBe(15)
        ->and($dupFile->awarded)->toBeFalse()
        ->and($dupFile->reason)->toBe('already_awarded');

    $fifthFile = null;
    for ($itemId = 101; $itemId <= 104; $itemId++) {
        $fifthFile = $engine->handleStudyFileCompleted(new StudyFileCompleted($student->id, 1, $itemId, $at));
    }

    expect($fifthFile?->unlockedBadges[0]['slug'])->toBe('lettore-attivo')
        ->and($fifthFile?->unlockedBadges[0]['points'])->toBe(30);

    $failedQuiz = $engine->handleQuizCompleted(new QuizCompleted($student->id, 1, 200, 1, 60.0, false, $at));
    $belowThreshold = $engine->handleQuizCompleted(new QuizCompleted($student->id, 1, 200, 2, 70.0, true, $at));

    expect($failedQuiz->awarded)->toBeFalse()
        ->and($failedQuiz->reason)->toBe('below_threshold')
        ->and($belowThreshold->awarded)->toBeFalse()
        ->and($belowThreshold->reason)->toBe('below_threshold');

    $firstPass = $engine->handleQuizCompleted(new QuizCompleted($student->id, 1, 200, 3, 80.0, true, $at));
    $repeatSameQuiz = $engine->handleQuizCompleted(new QuizCompleted($student->id, 1, 200, 4, 100.0, true, $at));

    expect($firstPass->basePoints)->toBe(25)
        ->and($repeatSameQuiz->awarded)->toBeFalse()
        ->and($repeatSameQuiz->reason)->toBe('already_awarded');

    $fifthQuiz = null;
    for ($quizId = 201; $quizId <= 204; $quizId++) {
        $fifthQuiz = $engine->handleQuizCompleted(new QuizCompleted($student->id, 1, $quizId, $quizId, 90.0, true, $at));
    }

    expect($fifthQuiz?->unlockedBadges[0]['slug'])->toBe('maestro-del-ripasso')
        ->and($fifthQuiz?->unlockedBadges[0]['points'])->toBe(50);
});

test('multi-rule composite badge unlocks only once when all required rules are satisfied', function (): void {
    $badge = Badge::factory()->create([
        'slug' => 'mente-sociale',
        'name' => 'Mente Sociale',
        'points' => 40,
        'is_active' => true,
        'sort_order' => 99,
    ]);
    BadgeRule::factory()->create([
        'badge_id' => $badge->id,
        'event_type' => GamificationEventType::ThreadPublished,
        'metric' => BadgeRule::METRIC_COUNT,
        'threshold' => 1,
    ]);
    BadgeRule::factory()->create([
        'badge_id' => $badge->id,
        'event_type' => GamificationEventType::ReplyPublished,
        'metric' => BadgeRule::METRIC_COUNT,
        'threshold' => 1,
    ]);

    $student = User::factory()->create();
    $peer = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-18T10:00:00+01:00');

    $afterThread = $engine->handleThreadCreated(new ThreadCreated(1, 1, $student->id, $at));
    expect(array_column($afterThread->unlockedBadges, 'slug'))->toBe(['curioso']);

    $afterReply = $engine->handleReplyCreated(new ReplyCreated(1, 99, $peer->id, $student->id, $at));
    expect(array_column($afterReply->unlockedBadges, 'slug'))->toBe(['mente-sociale'])
        ->and($afterReply->badgePoints)->toBe(40);

    $afterSecondReply = $engine->handleReplyCreated(new ReplyCreated(2, 100, $peer->id, $student->id, $at));
    expect($afterSecondReply->unlockedBadges)->toBe([]);
});

test('admin and inactive students are skipped without awarding points or creating counters', function (): void {
    $admin = User::factory()->admin()->create();
    $inactive = User::factory()->inactive()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-18T12:00:00+01:00');

    $adminResult = $engine->handleUserLoggedIn(new UserLoggedIn($admin->id, $at));
    $inactiveResult = $engine->handleUserLoggedIn(new UserLoggedIn($inactive->id, $at));

    expect($adminResult->awarded)->toBeFalse()
        ->and($adminResult->reason)->toBe('ineligible_user')
        ->and($inactiveResult->awarded)->toBeFalse()
        ->and($inactiveResult->reason)->toBe('ineligible_user')
        ->and($admin->refresh()->total_points)->toBe(0)
        ->and($inactive->refresh()->total_points)->toBe(0)
        ->and(UserEventCounter::query()->count())->toBe(0)
        ->and(UserBadge::query()->count())->toBe(0);
});

test('file_completed pays once per student and material, across plan items and recreated plans', function (): void {
    $student = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-17T10:00:00+01:00');
    $material = Material::factory()->create();
    $first = StudyPlanItem::factory()->create(['material_id' => $material->id]);
    $repeated = StudyPlanItem::factory()->create(['material_id' => $material->id]);
    $other = StudyPlanItem::factory()->create();

    $complete = static fn (StudyPlanItem $item) => $engine->handleStudyFileCompleted(
        new StudyFileCompleted($student->id, $item->study_plan_id, $item->id, $at),
    );

    expect($complete($first)->basePoints)->toBe(15)
        ->and($complete($repeated)->reason)->toBe('already_awarded');

    $first->studyPlan->delete();
    $recreated = StudyPlanItem::factory()->create(['material_id' => $material->id]);

    expect($complete($recreated)->reason)->toBe('already_awarded')
        ->and($complete($other)->basePoints)->toBe(15)
        ->and(UserEventCounter::countsForUser($student->id)['file_completed'])->toBe(2);
});

test('material_uploaded pays once per student and file content', function (): void {
    $student = User::factory()->create();
    $classmate = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-17T10:00:00+01:00');

    $upload = static function (User $user, ?string $hash) use ($engine, $at) {
        $material = Material::factory()->create([
            'author_id' => $user->id,
            'stored_file_id' => StoredFile::factory()->create(['sha256_hash' => $hash])->id,
        ]);

        return $engine->handleMaterialUploaded(new MaterialUploaded($material->id, $material->course_id, $user->id, $at));
    };

    expect($upload($student, str_repeat('a', 64))->basePoints)->toBe(20)
        ->and($upload($student, str_repeat('a', 64))->reason)->toBe('already_awarded')
        ->and($upload($classmate, str_repeat('a', 64))->basePoints)->toBe(20)
        ->and($upload($student, str_repeat('b', 64))->basePoints)->toBe(20)
        ->and($upload($student, null)->basePoints)->toBe(20)
        ->and($upload($student, null)->basePoints)->toBe(20);
});

test('reply_marked_correct pays once per thread and reply author', function (): void {
    $asker = User::factory()->create();
    $helper = User::factory()->create();
    $other = User::factory()->create();
    $engine = app(GamificationEngineService::class);
    $at = new DateTimeImmutable('2026-12-17T10:00:00+01:00');
    $thread = Thread::factory()->create(['author_id' => $asker->id]);
    $first = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $helper->id]);
    $second = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $helper->id]);
    $third = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $other->id]);

    $mark = static fn (Reply $reply) => $engine->handleReplyMarkedCorrect(
        new ReplyMarkedCorrect($reply->id, $thread->id, $asker->id, (int) $reply->author_id, $at),
    );

    expect($mark($first)->basePoints)->toBe(30)
        ->and($mark($second)->reason)->toBe('already_awarded')
        ->and($mark($third)->basePoints)->toBe(30)
        ->and($mark($first)->reason)->toBe('already_awarded');
});
