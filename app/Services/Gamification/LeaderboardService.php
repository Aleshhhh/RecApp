<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Contracts\EnrollmentCheckerContract;
use App\Enums\GamificationEventType;
use App\Models\Badge;
use App\Models\BadgeRule;
use App\Models\Course;
use App\Models\StudyPlan;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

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

    public function findPlanForLeaderboard(int $planId): ?StudyPlan
    {
        return StudyPlan::query()->with('course')->find($planId);
    }

    /**
     * Compute a student's rank via the v_user_leaderboard PostgreSQL view
     * (total_points DESC, badges_count DESC, user_id ASC).
     */
    public static function rankForUser(User $user): int
    {
        if (DB::getDriverName() === 'pgsql') {
            $rank = DB::table('v_user_leaderboard')
                ->where('user_id', $user->id)
                ->value('rank');

            if (is_numeric($rank)) {
                return (int) $rank;
            }
        }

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
                                    '(select count(*) from user_badges where users.id = user_badges.user_id) > ?',
                                    [$userBadgesCount],
                                )->orWhere(static function ($idTieQuery) use ($user, $userBadgesCount): void {
                                    $idTieQuery->whereRaw(
                                        '(select count(*) from user_badges where users.id = user_badges.user_id) = ?',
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
                /** @var \Illuminate\Support\Collection<int, stdClass> $viewRows */
                $viewRows = DB::table('v_user_leaderboard')
                    ->orderBy('rank')
                    ->limit(self::GENERAL_CACHE_LIMIT)
                    ->get();

                if ($viewRows->isEmpty()) {
                    return [];
                }

                $userIds = $viewRows
                    ->pluck('user_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();

                $badgesByUser = UserBadge::query()
                    ->whereIn('user_id', $userIds)
                    ->with('badge:id,slug,name,icon_key,points')
                    ->get()
                    ->sortByDesc('badge.points') // The page only shows the first few: the hardest ones.
                    ->groupBy('user_id');

                // The view has no last access date, so the streak comes from the model.
                $users = User::query()->whereIn('id', $userIds)->get()->keyBy('id');

                $result = [];

                foreach ($viewRows as $row) {
                    $userId = (int) $row->user_id;
                    $badges = [];

                    foreach ($badgesByUser->get($userId, new Collection) as $userBadge) {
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

                    $result[] = [
                        'rank' => (int) $row->rank,
                        'user_id' => $userId,
                        'name' => (string) $row->name,
                        'username' => (string) $row->username,
                        'total_points' => (int) $row->total_points,
                        'current_streak' => $users->get($userId)?->activeStreak() ?? 0,
                        'badges_count' => (int) $row->badges_count,
                        'badges' => $badges,
                        'completed_files' => (int) $row->completed_files,
                        'passed_quizzes' => (int) $row->passed_quizzes,
                        'level' => (int) $row->level,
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

                /** @var \Illuminate\Support\Collection<int, stdClass> $viewRows */
                $viewRows = DB::table('v_study_plan_family_leaderboard')
                    ->where('root_plan_id', $rootPlanId)
                    // Opening a plan is not taking part (GDD §5): a completed step or a quiz attempt is.
                    // Everyone left out sorts last in the view, so the ranks stay contiguous.
                    ->where(static fn (Builder $taken): Builder => $taken
                        ->where('completion_percentage', '>', 0)
                        ->orWhereNotNull('average_quiz_score'))
                    ->orderBy('rank')
                    ->get();

                $ranked = [];

                foreach ($viewRows as $row) {
                    $completedAt = is_string($row->completed_at)
                        ? CarbonImmutable::parse($row->completed_at)->toIso8601String()
                        : null;

                    $ranked[] = [
                        'rank' => (int) $row->rank,
                        'user_id' => (int) $row->user_id,
                        'name' => (string) $row->name,
                        'username' => (string) $row->username,
                        'completion_percentage' => (float) $row->completion_percentage,
                        'average_quiz_score' => $row->average_quiz_score !== null ? (float) $row->average_quiz_score : null,
                        'completed_at' => $completedAt,
                        'is_cloned_copy' => (bool) $row->is_cloned_copy,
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
                    ? $user->activeStreak()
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
                'description' => $earned || $badge->rules->isEmpty()
                    ? $badge->description
                    : $badge->rules->map($this->goal(...))->implode(' e ').'.',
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
     * What is still to do: seeded descriptions tell what was done, so they only fit earned badges.
     */
    private function goal(BadgeRule $rule): string
    {
        $n = $rule->threshold;

        if ($rule->isStreakRule()) {
            return $n === 1
                ? 'Accedi per 1 giorno'
                : "Mantieni una streak di {$n} giorni consecutivi di accesso";
        }

        [$one, $many] = match ($rule->event_type) {
            GamificationEventType::Login => ['Effettua il tuo primo accesso', "Accedi in {$n} giorni diversi"],
            GamificationEventType::MaterialUploaded => ['Condividi il tuo primo materiale didattico', "Carica {$n} materiali didattici"],
            GamificationEventType::ThreadPublished => ['Pubblica la tua prima discussione', "Pubblica {$n} discussioni"],
            GamificationEventType::ReplyPublished => ['Rispondi a una discussione di un collega', "Pubblica {$n} risposte nelle discussioni dei colleghi"],
            GamificationEventType::ReplyMarkedCorrect => ['Fai scegliere una tua risposta come soluzione', "Fai scegliere {$n} tue risposte come soluzione"],
            GamificationEventType::FileCompleted => ['Completa un file in un piano di studio', "Completa {$n} file nei piani di studio"],
            GamificationEventType::QuizCompleted => ['Supera un quiz in un piano di studio', "Supera {$n} quiz nei piani di studio"],
        };

        return $n === 1 ? $one : $many;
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
