<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Contracts\SystemParameterContract;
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
use App\Models\GamificationTransaction;
use App\Models\Material;
use App\Models\Reply;
use App\Models\StudyPlanItem;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class GamificationEngineService
{
    public const string LEADERBOARD_CACHE_KEY = 'gamification.leaderboard.general';

    private const string ROME_TIMEZONE = 'Europe/Rome';

    /** @var array<string, int> */
    private const array DEFAULT_POINTS = [
        'login' => 5,
        'material_uploaded' => 20,
        'thread_published' => 5,
        'reply_published' => 10,
        'reply_marked_correct' => 30,
        'file_completed' => 15,
        'quiz_completed' => 25,
    ];

    /** @var array<string, array{key: string, default: int}> */
    private const array DAILY_CAP_PARAMETERS = [
        'material_uploaded' => [
            'key' => 'gamification.daily_cap.material_uploaded',
            'default' => 5,
        ],
        'thread_published' => [
            'key' => 'gamification.daily_cap.thread_published',
            'default' => 3,
        ],
    ];

    public function __construct(
        private readonly SystemParameterContract $parameters,
        private readonly DailyMissionService $dailyMissions,
    ) {}

    public function handleUserLoggedIn(UserLoggedIn $event): GamificationResult
    {
        $romeTime = CarbonImmutable::instance($event->occurredAt)->setTimezone(self::ROME_TIMEZONE);

        return $this->processEvent(
            userId: $event->userId,
            eventType: GamificationEventType::Login,
            deduplicationKey: 'date:'.$romeTime->toDateString(),
            occurredAt: $event->occurredAt,
            metadata: ['ip_address' => $event->ipAddress],
        );
    }

    public function handleMaterialUploaded(MaterialUploaded $event): GamificationResult
    {
        $hash = Material::query()->with('storedFile')->find($event->materialId)?->storedFile?->sha256_hash;
        $materialKey = 'material:'.$event->materialId;

        return $this->processEvent(
            userId: $event->uploaderId,
            eventType: GamificationEventType::MaterialUploaded,
            deduplicationKey: $hash === null ? $materialKey : 'sha256:'.$hash,
            // Awards written before the content hash was the key are stored per material.
            equivalentKeys: $hash === null ? [] : $this->prefixedIds('material:', Material::query()
                ->where('author_id', $event->uploaderId)
                ->whereHas('storedFile', static fn (Builder $file): Builder => $file->where('sha256_hash', $hash))),
            occurredAt: $event->occurredAt,
            metadata: [
                'material_id' => $event->materialId,
                'course_id' => $event->courseId,
            ],
        );
    }

    public function handleThreadCreated(ThreadCreated $event): GamificationResult
    {
        return $this->processEvent(
            userId: $event->authorId,
            eventType: GamificationEventType::ThreadPublished,
            deduplicationKey: 'thread:'.$event->threadId,
            occurredAt: $event->occurredAt,
            metadata: [
                'thread_id' => $event->threadId,
                'course_id' => $event->courseId,
            ],
        );
    }

    public function handleReplyCreated(ReplyCreated $event): GamificationResult
    {
        if ($event->authorId === $event->threadAuthorId) {
            return GamificationResult::skipped('self_interaction');
        }

        return $this->processEvent(
            userId: $event->authorId,
            eventType: GamificationEventType::ReplyPublished,
            deduplicationKey: 'reply:'.$event->replyId,
            occurredAt: $event->occurredAt,
            metadata: [
                'reply_id' => $event->replyId,
                'thread_id' => $event->threadId,
                'thread_author_id' => $event->threadAuthorId,
            ],
        );
    }

    public function handleReplyMarkedCorrect(ReplyMarkedCorrect $event): GamificationResult
    {
        if ($event->replyAuthorId === $event->threadAuthorId) {
            return GamificationResult::skipped('self_interaction');
        }

        return $this->processEvent(
            userId: $event->replyAuthorId,
            eventType: GamificationEventType::ReplyMarkedCorrect,
            deduplicationKey: 'thread:'.$event->threadId,
            occurredAt: $event->occurredAt,
            metadata: [
                'reply_id' => $event->replyId,
                'thread_id' => $event->threadId,
                'thread_author_id' => $event->threadAuthorId,
            ],
            // Awards written before the thread was the key are stored per reply.
            equivalentKeys: $this->prefixedIds('reply:', Reply::query()
                ->where('thread_id', $event->threadId)
                ->where('author_id', $event->replyAuthorId)),
        );
    }

    public function handleStudyFileCompleted(StudyFileCompleted $event): GamificationResult
    {
        $materialId = StudyPlanItem::query()->whereKey($event->studyPlanItemId)->value('material_id');

        return $this->processEvent(
            userId: $event->userId,
            eventType: GamificationEventType::FileCompleted,
            deduplicationKey: $materialId === null ? 'study_plan_item:'.$event->studyPlanItemId : 'material:'.$materialId,
            // Awards written before the material was the key are stored per plan item.
            equivalentKeys: $materialId === null ? [] : $this->prefixedIds('study_plan_item:', StudyPlanItem::query()
                ->where('material_id', $materialId)),
            occurredAt: $event->occurredAt,
            metadata: [
                'study_plan_id' => $event->studyPlanId,
                'study_plan_item_id' => $event->studyPlanItemId,
            ],
            studyPlanId: $event->studyPlanId,
        );
    }

    public function handleQuizCompleted(QuizCompleted $event): GamificationResult
    {
        $threshold = $this->parameters->getFloat('study_plans.quiz_pass_threshold_percent', 75.0);

        if (! $event->passed || $event->scorePercentage < $threshold) {
            return GamificationResult::skipped('below_threshold');
        }

        return $this->processEvent(
            userId: $event->userId,
            eventType: GamificationEventType::QuizCompleted,
            deduplicationKey: 'quiz:'.$event->quizId,
            occurredAt: $event->occurredAt,
            metadata: [
                'study_plan_id' => $event->studyPlanId,
                'quiz_id' => $event->quizId,
                'quiz_attempt_id' => $event->quizAttemptId,
                'score_percentage' => $event->scorePercentage,
            ],
            studyPlanId: $event->studyPlanId,
            repeatMovesMissions: $event->isDueReview,
        );
    }

    /**
     * Atomically evaluate deduplication, daily caps, streak progression, counters,
     * badge rules, and total_points inside a single DB transaction (RNF-5.4).
     *
     * @param  array<string, mixed>  $metadata
     * @param  list<string>  $equivalentKeys  other keys that mean this has already been paid
     * @param  bool  $repeatMovesMissions  already paid, but still counts for the missions of the day (ADR-010)
     */
    private function processEvent(
        int $userId,
        GamificationEventType $eventType,
        string $deduplicationKey,
        DateTimeImmutable $occurredAt,
        array $metadata = [],
        ?int $studyPlanId = null,
        array $equivalentKeys = [],
        bool $repeatMovesMissions = false,
    ): GamificationResult {
        $romeTime = CarbonImmutable::instance($occurredAt)->setTimezone(self::ROME_TIMEZONE);
        $awardedOn = $romeTime->toDateString();

        return DB::transaction(function () use (
            $userId,
            $eventType,
            $deduplicationKey,
            $occurredAt,
            $romeTime,
            $awardedOn,
            $metadata,
            $studyPlanId,
            $equivalentKeys,
            $repeatMovesMissions,
        ): GamificationResult {
            $user = User::query()
                ->whereKey($userId)
                ->lockForUpdate()
                ->first();

            if ($user === null || ! $user->is_active || ! $user->isStudent()) {
                return GamificationResult::skipped('ineligible_user');
            }

            if ($eventType === GamificationEventType::Login && $user->last_login_date?->toDateString() === $awardedOn) {
                return GamificationResult::skipped('already_awarded', $user->current_streak, $user->longest_streak);
            }

            $alreadyProcessed = GamificationTransaction::query()
                ->where('user_id', $user->id)
                ->where('event_type', $eventType->value)
                ->whereIn('deduplication_key', [$deduplicationKey, ...$equivalentKeys])
                ->exists();

            if ($alreadyProcessed && $repeatMovesMissions) {
                return $this->awardMissionsOnly($user, $eventType, $romeTime);
            }

            if ($alreadyProcessed) {
                return GamificationResult::skipped('already_awarded', $user->current_streak, $user->longest_streak);
            }

            $dailyCapConfig = self::DAILY_CAP_PARAMETERS[$eventType->value] ?? null;

            if ($dailyCapConfig !== null) {
                $dailyCap = max(0, $this->parameters->getInt($dailyCapConfig['key'], $dailyCapConfig['default']));
                $todayCount = GamificationTransaction::query()
                    ->where('user_id', $user->id)
                    ->where('event_type', $eventType->value)
                    ->where('awarded_on', $awardedOn)
                    ->where('points_awarded', '>', 0)
                    ->count();

                if ($todayCount >= $dailyCap) {
                    return GamificationResult::skipped('daily_cap_reached', $user->current_streak, $user->longest_streak);
                }
            }

            $basePoints = max(
                0,
                $this->parameters->getInt(
                    'gamification.points.'.$eventType->value,
                    self::DEFAULT_POINTS[$eventType->value],
                ),
            );

            $previousLongestStreak = $user->longest_streak;

            if ($eventType === GamificationEventType::Login) {
                $yesterday = $romeTime->subDay()->toDateString();
                $newStreak = ($user->last_login_date?->toDateString() === $yesterday)
                    ? ($user->current_streak + 1)
                    : 1;

                $user->current_streak = $newStreak;
                $user->longest_streak = max($previousLongestStreak, $newStreak);
                $user->last_login_date = $romeTime->startOfDay();
            }

            GamificationTransaction::query()->create([
                'user_id' => $user->id,
                'event_type' => $eventType,
                'deduplication_key' => $deduplicationKey,
                'points_awarded' => $basePoints,
                'awarded_on' => $awardedOn,
                'metadata' => $metadata,
                'occurred_at' => $occurredAt,
            ]);

            $counter = UserEventCounter::query()
                ->where('user_id', $user->id)
                ->where('event_type', $eventType->value)
                ->lockForUpdate()
                ->first();

            if ($counter === null) {
                UserEventCounter::query()->create([
                    'user_id' => $user->id,
                    'event_type' => $eventType,
                    'count' => 1,
                    'last_event_at' => $occurredAt,
                ]);
            } else {
                $counter->update([
                    'count' => $counter->count + 1,
                    'last_event_at' => $occurredAt,
                ]);
            }

            $counters = UserEventCounter::countsForUser($user->id);

            $streakBonuses = $this->readStreakBonuses();
            $badgePoints = 0;
            $unlockedBadges = [];
            $coveredStreakThresholds = [];

            /** @var Collection<int, Badge> $candidateBadges */
            $candidateBadges = Badge::query()
                ->active()
                ->with('rules')
                ->whereHas('rules', static fn (Builder $ruleQuery): Builder => $ruleQuery->where('event_type', $eventType->value))
                ->whereDoesntHave('userBadges', static fn (Builder $userBadgeQuery): Builder => $userBadgeQuery->where('user_id', $user->id))
                ->orderBy('sort_order')
                ->get();

            foreach ($candidateBadges as $badge) {
                if (! $this->rulesSatisfied($badge->rules, $counters, $user->current_streak)) {
                    continue;
                }

                $awardedBadgePoints = $badge->points;

                if ($badge->rules->count() === 1) {
                    /** @var BadgeRule $singleRule */
                    $singleRule = $badge->rules->first();

                    if ($singleRule->isStreakRule()) {
                        $coveredStreakThresholds[] = $singleRule->threshold;

                        if (array_key_exists($singleRule->threshold, $streakBonuses)) {
                            $awardedBadgePoints = $streakBonuses[$singleRule->threshold];
                        }
                    }
                } else {
                    foreach ($badge->rules as $rule) {
                        if ($rule->isStreakRule()) {
                            $coveredStreakThresholds[] = $rule->threshold;
                        }
                    }
                }

                UserBadge::query()->create([
                    'user_id' => $user->id,
                    'badge_id' => $badge->id,
                    'points_awarded' => $awardedBadgePoints,
                    'awarded_at' => $occurredAt,
                    'notified_at' => null,
                ]);

                $badgePoints += $awardedBadgePoints;
                $unlockedBadges[] = [
                    'badge_id' => $badge->id,
                    'slug' => $badge->slug,
                    'name' => $badge->name,
                    'icon_key' => $badge->icon_key,
                    'points' => $awardedBadgePoints,
                ];
            }

            $streakBonusPoints = 0;

            if (
                $eventType === GamificationEventType::Login
                && $user->current_streak > $previousLongestStreak
                && array_key_exists($user->current_streak, $streakBonuses)
                && ! in_array($user->current_streak, $coveredStreakThresholds, true)
            ) {
                $alreadyHasStreakBadge = UserBadge::query()
                    ->where('user_id', $user->id)
                    ->whereHas('badge.rules', static fn (Builder $ruleQuery): Builder => $ruleQuery
                        ->where('event_type', GamificationEventType::Login->value)
                        ->where('metric', BadgeRule::METRIC_STREAK)
                        ->where('threshold', $user->current_streak))
                    ->exists();

                if (! $alreadyHasStreakBadge) {
                    $streakBonusPoints = $streakBonuses[$user->current_streak];
                }
            }

            $missionOutcome = $this->dailyMissions->recordProgress($user, $eventType, $romeTime);
            $missionPoints = $missionOutcome['points_awarded'];

            $totalAwarded = $basePoints + $badgePoints + $streakBonusPoints + $missionPoints;
            $user->total_points += $totalAwarded;
            $user->save();

            DB::afterCommit(static function () use ($studyPlanId): void {
                LeaderboardService::forgetGeneralCache();

                if ($studyPlanId !== null) {
                    LeaderboardService::forgetStudyPlanCache($studyPlanId);
                }
            });

            return new GamificationResult(
                awarded: true,
                reason: 'awarded',
                basePoints: $basePoints,
                badgePoints: $badgePoints,
                streakBonusPoints: $streakBonusPoints,
                totalPointsAwarded: $totalAwarded,
                currentStreak: $user->current_streak,
                longestStreak: $user->longest_streak,
                unlockedBadges: $unlockedBadges,
                missionPoints: $missionPoints,
                completedMissions: $missionOutcome['completed_missions'],
            );
        });
    }

    private function awardMissionsOnly(User $user, GamificationEventType $eventType, CarbonImmutable $romeTime): GamificationResult
    {
        $outcome = $this->dailyMissions->recordProgress($user, $eventType, $romeTime);

        if ($outcome['points_awarded'] > 0) {
            $user->total_points += $outcome['points_awarded'];
            $user->save();
            DB::afterCommit(LeaderboardService::forgetGeneralCache(...));
        }

        return new GamificationResult(
            awarded: $outcome['points_awarded'] > 0,
            reason: 'already_awarded',
            totalPointsAwarded: $outcome['points_awarded'],
            currentStreak: $user->current_streak,
            longestStreak: $user->longest_streak,
            missionPoints: $outcome['points_awarded'],
            completedMissions: $outcome['completed_missions'],
        );
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @return list<string>
     */
    private function prefixedIds(string $prefix, Builder $query): array
    {
        return array_values($query->pluck('id')->map(static fn (mixed $id): string => $prefix.(int) $id)->all());
    }

    /**
     * @param  Collection<int, BadgeRule>  $rules
     * @param  array<string, int>  $counters
     */
    private function rulesSatisfied(Collection $rules, array $counters, int $currentStreak): bool
    {
        if ($rules->isEmpty()) {
            return false;
        }

        foreach ($rules as $rule) {
            if ($rule->isStreakRule()) {
                if ($currentStreak < $rule->threshold) {
                    return false;
                }

                continue;
            }

            $eventCount = $counters[$rule->event_type->value] ?? 0;

            if ($eventCount < $rule->threshold) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, int>
     */
    private function readStreakBonuses(): array
    {
        $raw = $this->parameters->get('gamification.streak_bonuses', []);

        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];

        foreach ($raw as $days => $bonus) {
            if (! is_numeric($days) || ! is_numeric($bonus)) {
                continue;
            }

            $normalized[(int) $days] = max(0, (int) $bonus);
        }

        return $normalized;
    }
}
