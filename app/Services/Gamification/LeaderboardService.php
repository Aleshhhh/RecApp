<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Contracts\EnrollmentCheckerContract;
use App\Enums\GamificationEventType;
use App\Enums\UserRole;
use App\Models\Badge;
use App\Models\Course;
use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

final class LeaderboardService
{
    public const int CACHE_TTL_SECONDS = 60;

    public const string GENERAL_CACHE_KEY = GamificationEngineService::LEADERBOARD_CACHE_KEY;

    private const int GENERAL_CACHE_LIMIT = 100;

    public function __construct(
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    public static function forgetGeneralCache(): void
    {
        Cache::forget(self::GENERAL_CACHE_KEY);
    }

    public static function forgetStudyPlanCache(int $studyPlanId): void
    {
        $sourceId = StudyPlan::query()->whereKey($studyPlanId)->value('source_study_plan_id');
        $rootId = is_numeric($sourceId) ? (int) $sourceId : $studyPlanId;

        Cache::forget(self::studyPlanCacheKey($rootId));
    }

    public static function studyPlanCacheKey(int $rootPlanId): string
    {
        return sprintf('gamification.leaderboard.study_plan.%d', $rootPlanId);
    }

    /**
     * Compute a student's rank using the exact same tie-breaker order as generalLeaderboard():
     * total_points DESC, user_badges_count DESC, id ASC.
     */
    public static function rankForUser(User $user): int
    {
        $userBadgesCount = $user->userBadges()->count();

        $higherRanked = User::query()
            ->active()
            ->students()
            ->where(static function ($query) use ($user, $userBadgesCount): void {
                $query->where('total_points', '>', $user->total_points)
                    ->orWhere(static function ($tieQuery) use ($user, $userBadgesCount): void {
                        $tieQuery->where('total_points', $user->total_points)
                            ->where(static function ($badgeTieQuery) use ($user, $userBadgesCount): void {
                                $badgeTieQuery->whereRaw(
                                    '(select count(*) from "user_badges" where "users"."id" = "user_badges"."user_id") > ?',
                                    [$userBadgesCount],
                                )->orWhere(static function ($idTieQuery) use ($user, $userBadgesCount): void {
                                    $idTieQuery->whereRaw(
                                        '(select count(*) from "user_badges" where "users"."id" = "user_badges"."user_id") = ?',
                                        [$userBadgesCount],
                                    )->where('id', '<', $user->id);
                                });
                            });
                    });
            })
            ->count();

        return $higherRanked + 1;
    }

    /**
     * @return list<array{
     *     rank: int,
     *     user_id: int,
     *     name: string,
     *     username: string,
     *     total_points: int,
     *     current_streak: int,
     *     badges_count: int,
     *     badges: list<array{slug: string, name: string, icon_key: string}>,
     *     completed_files: int,
     *     passed_quizzes: int,
     *     level: int
     * }>
     */
    public function generalLeaderboard(int $limit = 50): array
    {
        /** @var list<array{rank: int, user_id: int, name: string, username: string, total_points: int, current_streak: int, badges_count: int, badges: list<array{slug: string, name: string, icon_key: string}>, completed_files: int, passed_quizzes: int, level: int}> $rows */
        $rows = Cache::remember(
            self::GENERAL_CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            static function (): array {
                /** @var Collection<int, User> $students */
                $students = User::query()
                    ->active()
                    ->students()
                    ->withCount('userBadges')
                    ->with(['userBadges.badge', 'eventCounters'])
                    ->orderByDesc('total_points')
                    ->orderByDesc('user_badges_count')
                    ->orderBy('id')
                    ->limit(self::GENERAL_CACHE_LIMIT)
                    ->get();

                $result = [];

                foreach ($students as $index => $student) {
                    $badges = [];

                    foreach ($student->userBadges as $userBadge) {
                        $badge = $userBadge->badge;

                        if ($badge === null) {
                            continue;
                        }

                        $badges[] = [
                            'slug' => $badge->slug,
                            'name' => $badge->name,
                            'icon_key' => $badge->icon_key,
                        ];
                    }

                    $completedFiles = 0;
                    $passedQuizzes = 0;

                    foreach ($student->eventCounters as $counter) {
                        if ($counter->event_type === GamificationEventType::FileCompleted) {
                            $completedFiles = $counter->count;
                        } elseif ($counter->event_type === GamificationEventType::QuizCompleted) {
                            $passedQuizzes = $counter->count;
                        }
                    }

                    $result[] = [
                        'rank' => $index + 1,
                        'user_id' => $student->id,
                        'name' => $student->name,
                        'username' => $student->username,
                        'total_points' => $student->total_points,
                        'current_streak' => $student->current_streak,
                        'badges_count' => (int) ($student->getAttribute('user_badges_count') ?? count($badges)),
                        'badges' => $badges,
                        'completed_files' => $completedFiles,
                        'passed_quizzes' => $passedQuizzes,
                        'level' => intdiv($student->total_points, 250) + 1,
                    ];
                }

                return $result;
            },
        );

        return array_slice($rows, 0, max(1, min(self::GENERAL_CACHE_LIMIT, $limit)));
    }

    /**
     * @return array{
     *     root_plan_id: int,
     *     plan_title: string,
     *     course_name: string,
     *     participants_count: int,
     *     rows: list<array{
     *         rank: int,
     *         user_id: int,
     *         name: string,
     *         username: string,
     *         completion_percentage: float,
     *         average_quiz_score: float|null,
     *         completed_at: string|null,
     *         is_cloned_copy: bool
     *     }>
     * }
     */
    public function studyPlanLeaderboard(StudyPlan $plan, int $limit = 50): array
    {
        $rootPlanId = $plan->source_study_plan_id ?? $plan->id;

        /** @var array{root_plan_id: int, plan_title: string, course_name: string, participants_count: int, rows: list<array{rank: int, user_id: int, name: string, username: string, completion_percentage: float, average_quiz_score: float|null, completed_at: string|null, is_cloned_copy: bool}>} $cached */
        $cached = Cache::remember(
            self::studyPlanCacheKey($rootPlanId),
            self::CACHE_TTL_SECONDS,
            static function () use ($plan, $rootPlanId): array {
                $rootPlan = $rootPlanId === $plan->id
                    ? $plan->loadMissing('course')
                    : (StudyPlan::query()->with('course')->find($rootPlanId) ?? $plan->loadMissing('course'));

                /** @var Course|null $course */
                $course = $rootPlan->course;

                /** @var list<int> $familyPlanIds */
                $familyPlanIds = StudyPlan::query()
                    ->where('id', $rootPlanId)
                    ->orWhere('source_study_plan_id', $rootPlanId)
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();

                if (! in_array($plan->id, $familyPlanIds, true)) {
                    $familyPlanIds[] = $plan->id;
                }

                /** @var Collection<int, StudyPlanProgress> $progressRows */
                $progressRows = StudyPlanProgress::query()
                    ->whereIn('study_plan_id', $familyPlanIds)
                    ->whereHas('user', static function ($userQuery): void {
                        $userQuery->where('is_active', true)
                            ->where('role', UserRole::Student->value);
                    })
                    ->with('user:id,name,username')
                    ->get();

                /** @var array<int, array{user_id: int, name: string, username: string, completion_percentage: float, average_quiz_score: float|null, completed_at: string|null, is_cloned_copy: bool}> $bestByUser */
                $bestByUser = [];

                foreach ($progressRows as $progress) {
                    $student = $progress->user;

                    if ($student === null) {
                        continue;
                    }

                    $candidate = [
                        'user_id' => $student->id,
                        'name' => $student->name,
                        'username' => $student->username,
                        'completion_percentage' => $progress->completion_percentage,
                        'average_quiz_score' => $progress->average_quiz_score,
                        'completed_at' => $progress->completed_at?->toIso8601String(),
                        'is_cloned_copy' => $progress->study_plan_id !== $rootPlanId,
                    ];

                    if (! array_key_exists($student->id, $bestByUser)) {
                        $bestByUser[$student->id] = $candidate;

                        continue;
                    }

                    $existing = $bestByUser[$student->id];

                    $candidateScore = $candidate['average_quiz_score'] ?? -1.0;
                    $existingScore = $existing['average_quiz_score'] ?? -1.0;

                    $isBetter = $candidate['completion_percentage'] > $existing['completion_percentage']
                        || (
                            $candidate['completion_percentage'] === $existing['completion_percentage']
                            && $candidateScore > $existingScore
                        )
                        || (
                            $candidate['completion_percentage'] === $existing['completion_percentage']
                            && $candidateScore === $existingScore
                            && $candidate['is_cloned_copy']
                            && ! $existing['is_cloned_copy']
                        );

                    if ($isBetter) {
                        $bestByUser[$student->id] = $candidate;
                    }
                }

                $sorted = array_values($bestByUser);

                usort(
                    $sorted,
                    static function (array $a, array $b): int {
                        if ($a['completion_percentage'] !== $b['completion_percentage']) {
                            return $b['completion_percentage'] <=> $a['completion_percentage'];
                        }

                        $scoreA = $a['average_quiz_score'] ?? -1.0;
                        $scoreB = $b['average_quiz_score'] ?? -1.0;

                        if ($scoreA !== $scoreB) {
                            return $scoreB <=> $scoreA;
                        }

                        if ($a['completed_at'] !== $b['completed_at']) {
                            if ($a['completed_at'] === null) {
                                return 1;
                            }

                            if ($b['completed_at'] === null) {
                                return -1;
                            }

                            return $a['completed_at'] <=> $b['completed_at'];
                        }

                        return $a['user_id'] <=> $b['user_id'];
                    },
                );

                $ranked = [];

                foreach ($sorted as $index => $row) {
                    $ranked[] = [
                        'rank' => $index + 1,
                        ...$row,
                    ];
                }

                return [
                    'root_plan_id' => $rootPlanId,
                    'plan_title' => $rootPlan->title,
                    'course_name' => $course !== null ? $course->name : 'Insegnamento',
                    'participants_count' => count($ranked),
                    'rows' => $ranked,
                ];
            },
        );

        $cached['rows'] = array_slice($cached['rows'], 0, max(1, $limit));

        return $cached;
    }

    /**
     * @return array{
     *     earned_count: int,
     *     total_count: int,
     *     unnotified_badges: list<array{slug: string, name: string, points: int, icon_key: string}>,
     *     badges: list<array{
     *         id: int,
     *         slug: string,
     *         name: string,
     *         description: string,
     *         icon_key: string,
     *         points: int,
     *         earned: bool,
     *         points_awarded: int|null,
     *         awarded_at: CarbonImmutable|null,
     *         progress_current: int,
     *         progress_target: int,
     *         progress_percent: int
     *     }>
     * }
     */
    public function studentBadgeShowcase(User $user, bool $markNotified = true): array
    {
        /** @var Collection<int, Badge> $allBadges */
        $allBadges = Badge::query()
            ->active()
            ->with('rules')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        /** @var Collection<int, UserBadge> $userBadges */
        $userBadges = UserBadge::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('badge_id');

        $counters = UserEventCounter::countsForUser($user->id);

        $badges = [];
        $unnotifiedBadges = [];
        $unnotifiedIds = [];
        $earnedCount = 0;

        foreach ($allBadges as $badge) {
            /** @var UserBadge|null $owned */
            $owned = $userBadges->get($badge->id);
            $earned = $owned !== null;

            if ($earned) {
                $earnedCount++;

                if ($owned->notified_at === null) {
                    $unnotifiedIds[] = $owned->id;
                    $unnotifiedBadges[] = [
                        'slug' => $badge->slug,
                        'name' => $badge->name,
                        'points' => $owned->points_awarded,
                        'icon_key' => $badge->icon_key,
                    ];
                }
            }

            $targetSum = 0;
            $currentSum = 0;

            foreach ($badge->rules as $rule) {
                $rawCurrent = $rule->isStreakRule()
                    ? $user->current_streak
                    : ($counters[$rule->event_type->value] ?? 0);

                $targetSum += $rule->threshold;
                $currentSum += min($rawCurrent, $rule->threshold);
            }

            $progressTarget = max(1, $targetSum);
            $progressCurrent = $earned ? $progressTarget : $currentSum;
            $progressPercent = (int) min(100, round(($progressCurrent / $progressTarget) * 100));

            $badges[] = [
                'id' => $badge->id,
                'slug' => $badge->slug,
                'name' => $badge->name,
                'description' => $badge->description,
                'icon_key' => $badge->icon_key,
                'points' => $badge->points,
                'earned' => $earned,
                'points_awarded' => $owned?->points_awarded,
                'awarded_at' => $owned?->awarded_at,
                'progress_current' => $progressCurrent,
                'progress_target' => $progressTarget,
                'progress_percent' => $progressPercent,
            ];
        }

        if ($markNotified && $unnotifiedIds !== []) {
            UserBadge::query()
                ->whereIn('id', $unnotifiedIds)
                ->update(['notified_at' => now()]);
        }

        return [
            'earned_count' => $earnedCount,
            'total_count' => count($badges),
            'unnotified_badges' => $unnotifiedBadges,
            'badges' => $badges,
        ];
    }

    /**
     * @return Collection<int, StudyPlan>
     */
    public function accessibleStudyPlansForLeaderboard(User $user): Collection
    {
        $query = StudyPlan::query()
            ->with('course')
            ->orderBy('title');

        if (! $user->isAdmin()) {
            $enrolledIds = $this->enrollmentChecker->enrolledCourseIds($user->id);

            $query->where(static function ($subQuery) use ($user, $enrolledIds): void {
                $subQuery->where('author_id', $user->id);

                if ($enrolledIds !== []) {
                    $subQuery->orWhere(static function ($publicQuery) use ($enrolledIds): void {
                        $publicQuery->where('is_public', true)
                            ->whereIn('course_id', $enrolledIds);
                    });
                }
            });
        }

        return $query->get();
    }
}
