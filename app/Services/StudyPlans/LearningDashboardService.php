<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\SystemParameterContract;
use App\Enums\StudyItemStatus;
use App\Models\CourseEnrollment;
use App\Models\QuizAttempt;
use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\User;
use App\Services\Gamification\LeaderboardService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class LearningDashboardService
{
    private const int CALENDAR_DAYS = 14;

    public function __construct(
        private readonly SystemParameterContract $parameters,
    ) {}

    /**
     * Build the full server-side learning state snapshot for the authenticated user (RF-3.4, RNF-4.3).
     * All relations are eager-loaded to guarantee zero N+1 queries under strict lazy-loading mode.
     *
     * @return array{
     *     summary: array{
     *         total_points: int,
     *         current_streak: int,
     *         longest_streak: int,
     *         completed_files_count: int,
     *         passed_quizzes_count: int,
     *         total_quiz_attempts: int,
     *         overall_quiz_average: float|null,
     *         active_plans_count: int,
     *         completed_plans_count: int,
     *         due_reviews_count: int,
     *         enrolled_courses_count: int,
     *         leaderboard_rank: int
     *     },
     *     in_progress_plans: list<array{
     *         progress_id: int,
     *         plan_id: int,
     *         title: string,
     *         course_id: int,
     *         course_name: string,
     *         course_code: string,
     *         author_name: string,
     *         completion_percentage: float,
     *         average_quiz_score: float|null,
     *         completed_items: int,
     *         total_items: int,
     *         spaced_retrieval_enabled: bool,
     *         next_review_date: CarbonImmutable|null,
     *         last_activity_at: CarbonImmutable|null
     *     }>,
     *     completed_plans: list<array{
     *         progress_id: int,
     *         plan_id: int,
     *         title: string,
     *         course_id: int,
     *         course_name: string,
     *         course_code: string,
     *         author_name: string,
     *         completion_percentage: float,
     *         average_quiz_score: float|null,
     *         completed_items: int,
     *         total_items: int,
     *         completed_at: CarbonImmutable|null
     *     }>,
     *     due_reviews: list<array{
     *         state_id: int,
     *         plan_id: int,
     *         plan_title: string,
     *         course_id: int,
     *         course_name: string,
     *         item_id: int,
     *         item_title: string,
     *         consecutive_quiz_passes: int,
     *         next_review_date: CarbonImmutable
     *     }>,
     *     upcoming_reviews: list<array{
     *         state_id: int,
     *         plan_id: int,
     *         plan_title: string,
     *         course_id: int,
     *         course_name: string,
     *         item_id: int,
     *         item_title: string,
     *         consecutive_quiz_passes: int,
     *         next_review_date: CarbonImmutable
     *     }>,
     *     review_calendar: list<array{date: CarbonImmutable, reviews_count: int}>,
     *     course_breakdown: list<array{
     *         course_id: int,
     *         code: string,
     *         name: string,
     *         credits: int,
     *         year_of_study: int,
     *         semester: int,
     *         is_elective: bool,
     *         plans_count: int,
     *         completed_items: int,
     *         total_items: int,
     *         average_completion: float,
     *         average_quiz_score: float|null
     *     }>,
     *     recent_attempts: list<array{
     *         attempt_id: int,
     *         plan_id: int|null,
     *         plan_title: string,
     *         course_name: string,
     *         material_title: string,
     *         score_percentage: float,
     *         correct_answers: int,
     *         total_questions: int,
     *         pass_threshold_percent: float,
     *         passed: bool,
     *         completed_at: CarbonImmutable
     *     }>,
     *     available_plans: list<array{
     *         plan_id: int,
     *         title: string,
     *         course_id: int,
     *         course_name: string,
     *         course_code: string,
     *         author_name: string,
     *         items_count: int,
     *         spaced_retrieval_enabled: bool
     *     }>
     * }
     */
    public function forUser(User $user): array
    {
        /** @var Collection<int, StudyPlanProgress> $progresses */
        $progresses = StudyPlanProgress::query()
            ->where('user_id', $user->id)
            ->with([
                'studyPlan.course.archive',
                'studyPlan.author',
                'itemStates.item.material',
            ])
            ->orderByDesc('last_activity_at')
            ->orderByDesc('updated_at')
            ->get();

        /** @var Collection<int, CourseEnrollment> $enrollments */
        $enrollments = CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->with('course')
            ->orderBy('id')
            ->get();

        /** @var Collection<int, QuizAttempt> $recentAttemptsCollection */
        $recentAttemptsCollection = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->with([
                'quiz.studyPlanItem.studyPlan.course',
                'quiz.studyPlanItem.material',
            ])
            ->orderByDesc('completed_at')
            ->limit(8)
            ->get();

        $totalQuizAttempts = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->count();

        $passedQuizzesCount = (int) QuizAttempt::query()
            ->where('user_id', $user->id)
            ->passed()
            ->distinct('quiz_id')
            ->count('quiz_id');

        $overallQuizAverage = QuizAttempt::averageBestScoreForUser($user->id, precision: 1);

        $leaderboardRank = LeaderboardService::rankForUser($user);

        $completedFilesCount = 0;
        $inProgressPlans = [];
        $completedPlans = [];
        $dueReviews = [];
        $upcomingReviews = [];
        $progressByCourse = [];
        $startedPlanIds = [];

        foreach ($progresses as $progress) {
            $plan = $progress->studyPlan;

            if ($plan === null) {
                continue;
            }

            $startedPlanIds[] = $plan->id;
            $course = $plan->course;
            // Mirrors StudyPlanPolicy::view without one enrollment query per plan.
            $canOpen = $user->isAdmin() || $plan->author_id === $user->id
                || ($plan->is_public && $enrollments->contains('course_id', $plan->course_id));

            if (! $canOpen) {
                $completedFilesCount += $progress->itemStates->where('status', StudyItemStatus::Completed)->count();

                continue;
            }

            // Archived courses are read-only history: nothing left to review or continue.
            $isArchived = $course?->isArchived() === true;
            $courseName = $course->name ?? 'Insegnamento';
            $courseCode = $course->code ?? 'N/D';
            $authorName = $plan->author->name ?? 'Studente RecApp';

            $totalItems = $progress->itemStates->count();
            $completedItems = 0;
            $earliestReview = null;

            foreach ($progress->itemStates as $state) {
                if ($state->status === StudyItemStatus::Completed) {
                    $completedFilesCount++;
                    $completedItems++;
                }

                if (! $isArchived && $plan->spaced_retrieval_enabled && $state->next_review_date !== null) {
                    if ($earliestReview === null || $state->next_review_date->lessThan($earliestReview)) {
                        $earliestReview = $state->next_review_date;
                    }

                    $reviewPayload = [
                        'state_id' => $state->id,
                        'plan_id' => $plan->id,
                        'plan_title' => $plan->title,
                        'course_id' => $plan->course_id,
                        'course_name' => $courseName,
                        'item_id' => $state->study_plan_item_id,
                        'item_title' => $state->item?->material->title ?? 'Materiale di studio',
                        'consecutive_quiz_passes' => $state->consecutive_quiz_passes,
                        'next_review_date' => $state->next_review_date,
                    ];

                    if ($state->isReviewDue()) {
                        $dueReviews[] = $reviewPayload;
                    } else {
                        $upcomingReviews[] = $reviewPayload;
                    }
                }
            }

            if ($course !== null) {
                $progressByCourse[$course->id][] = [
                    'completion_percentage' => $progress->completion_percentage,
                    'average_quiz_score' => $progress->average_quiz_score,
                    'completed_items' => $completedItems,
                    'total_items' => $totalItems,
                ];
            }

            if ($progress->isCompleted() || $progress->completion_percentage >= 100.0) {
                $completedPlans[] = [
                    'progress_id' => $progress->id,
                    'plan_id' => $plan->id,
                    'title' => $plan->title,
                    'course_id' => $plan->course_id,
                    'course_name' => $courseName,
                    'course_code' => $courseCode,
                    'author_name' => $authorName,
                    'completion_percentage' => $progress->completion_percentage,
                    'average_quiz_score' => $progress->average_quiz_score,
                    'completed_items' => $completedItems,
                    'total_items' => $totalItems,
                    'completed_at' => $progress->completed_at,
                ];
            } elseif (! $isArchived) {
                $inProgressPlans[] = [
                    'progress_id' => $progress->id,
                    'plan_id' => $plan->id,
                    'title' => $plan->title,
                    'course_id' => $plan->course_id,
                    'course_name' => $courseName,
                    'course_code' => $courseCode,
                    'author_name' => $authorName,
                    'completion_percentage' => $progress->completion_percentage,
                    'average_quiz_score' => $progress->average_quiz_score,
                    'completed_items' => $completedItems,
                    'total_items' => $totalItems,
                    'spaced_retrieval_enabled' => $plan->spaced_retrieval_enabled,
                    'next_review_date' => $earliestReview,
                    'last_activity_at' => $progress->last_activity_at ?? $progress->updated_at,
                ];
            }
        }

        usort(
            $dueReviews,
            static fn (array $a, array $b): int => $a['next_review_date'] <=> $b['next_review_date'],
        );

        usort(
            $upcomingReviews,
            static fn (array $a, array $b): int => $a['next_review_date'] <=> $b['next_review_date'],
        );

        // What is late has to be done today.
        $today = CarbonImmutable::today();
        $reviewsPerDay = [$today->toDateString() => count($dueReviews)];

        foreach ($upcomingReviews as $review) {
            $day = $review['next_review_date']->toDateString();
            $reviewsPerDay[$day] = ($reviewsPerDay[$day] ?? 0) + 1;
        }

        $reviewCalendar = [];

        for ($offset = 0; $offset < self::CALENDAR_DAYS; $offset++) {
            $day = $today->addDays($offset);
            $reviewCalendar[] = ['date' => $day, 'reviews_count' => $reviewsPerDay[$day->toDateString()] ?? 0];
        }

        $upcomingReviews = array_slice($upcomingReviews, 0, 5);

        $courseBreakdown = [];
        $enrolledCourseIds = [];

        foreach ($enrollments as $enrollment) {
            $course = $enrollment->course;

            if ($course === null) {
                continue;
            }

            $enrolledCourseIds[] = $course->id;
            $courseEntries = $progressByCourse[$course->id] ?? [];
            $plansCount = count($courseEntries);
            $courseCompletedItems = 0;
            $courseTotalItems = 0;
            $completionSum = 0.0;
            $quizScores = [];

            foreach ($courseEntries as $entry) {
                $courseCompletedItems += $entry['completed_items'];
                $courseTotalItems += $entry['total_items'];
                $completionSum += $entry['completion_percentage'];

                if ($entry['average_quiz_score'] !== null) {
                    $quizScores[] = $entry['average_quiz_score'];
                }
            }

            $courseBreakdown[] = [
                'course_id' => $course->id,
                'code' => $course->code,
                'name' => $course->name,
                'credits' => $course->credits,
                'year_of_study' => $course->year_of_study,
                'semester' => $course->semester,
                'is_elective' => $enrollment->is_elective,
                'plans_count' => $plansCount,
                'completed_items' => $courseCompletedItems,
                'total_items' => $courseTotalItems,
                'average_completion' => $plansCount > 0 ? round($completionSum / $plansCount, 1) : 0.0,
                'average_quiz_score' => $quizScores !== [] ? round(array_sum($quizScores) / count($quizScores), 1) : null,
            ];
        }

        $recentAttempts = [];
        $defaultThreshold = $this->parameters->getFloat('study_plans.quiz_pass_threshold_percent', 75.0);

        foreach ($recentAttemptsCollection as $attempt) {
            $item = $attempt->quiz?->studyPlanItem;
            $plan = $item?->studyPlan;

            $recentAttempts[] = [
                'attempt_id' => $attempt->id,
                'plan_id' => $plan?->id,
                'plan_title' => $plan->title ?? 'Piano di studio',
                'course_name' => $plan?->course->name ?? 'Insegnamento',
                'material_title' => $item?->material->title ?? 'Quiz di verifica',
                'score_percentage' => $attempt->score_percentage,
                'correct_answers' => $attempt->correct_answers,
                'total_questions' => $attempt->total_questions,
                'pass_threshold_percent' => $attempt->quiz->pass_threshold_percent ?? $defaultThreshold,
                'passed' => $attempt->passed,
                'completed_at' => $attempt->completed_at,
            ];
        }

        $availablePlans = $this->findAvailablePlans($enrolledCourseIds, $startedPlanIds);

        return [
            'summary' => [
                'total_points' => $user->total_points,
                'current_streak' => $user->current_streak,
                'longest_streak' => $user->longest_streak,
                'completed_files_count' => $completedFilesCount,
                'passed_quizzes_count' => $passedQuizzesCount,
                'total_quiz_attempts' => $totalQuizAttempts,
                'overall_quiz_average' => $overallQuizAverage,
                'active_plans_count' => count($inProgressPlans) + count($completedPlans),
                'completed_plans_count' => count($completedPlans),
                'due_reviews_count' => count($dueReviews),
                'enrolled_courses_count' => count($courseBreakdown),
                'leaderboard_rank' => $leaderboardRank,
            ],
            'in_progress_plans' => $inProgressPlans,
            'completed_plans' => $completedPlans,
            'due_reviews' => $dueReviews,
            'upcoming_reviews' => $upcomingReviews,
            'review_calendar' => $reviewCalendar,
            'course_breakdown' => $courseBreakdown,
            'recent_attempts' => $recentAttempts,
            'available_plans' => $availablePlans,
        ];
    }

    /**
     * @param  list<int>  $enrolledCourseIds
     * @param  list<int>  $startedPlanIds
     * @return list<array{
     *     plan_id: int,
     *     title: string,
     *     course_id: int,
     *     course_name: string,
     *     course_code: string,
     *     author_name: string,
     *     items_count: int,
     *     spaced_retrieval_enabled: bool
     * }>
     */
    private function findAvailablePlans(array $enrolledCourseIds, array $startedPlanIds): array
    {
        if ($enrolledCourseIds === []) {
            return [];
        }

        $query = StudyPlan::query()
            ->visible()
            ->whereIn('course_id', $enrolledCourseIds)
            ->whereHas('course', static fn ($course) => $course->notArchived())
            ->with(['course', 'author'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->limit(4);

        if ($startedPlanIds !== []) {
            $query->whereNotIn('id', $startedPlanIds);
        }

        /** @var Collection<int, StudyPlan> $plans */
        $plans = $query->get();

        $result = [];

        foreach ($plans as $plan) {
            $result[] = [
                'plan_id' => $plan->id,
                'title' => $plan->title,
                'course_id' => $plan->course_id,
                'course_name' => $plan->course->name ?? 'Insegnamento',
                'course_code' => $plan->course->code ?? 'N/D',
                'author_name' => $plan->author->name ?? 'Studente RecApp',
                'items_count' => (int) ($plan->getAttribute('items_count') ?? 0),
                'spaced_retrieval_enabled' => $plan->spaced_retrieval_enabled,
            ];
        }

        return $result;
    }
}
