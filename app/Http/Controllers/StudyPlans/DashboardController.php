<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Http\Controllers\Controller;
use App\Services\Gamification\DailyMissionService;
use App\Services\Gamification\LeaderboardService;
use App\Services\StudyPlans\LearningDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly LearningDashboardService $dashboardService,
        private readonly DailyMissionService $dailyMissionService,
        private readonly LeaderboardService $leaderboardService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $user->loadMissing('studentProfile.degreeProgram');

        $dashboard = $this->dashboardService->forUser($user);
        $dailyMissions = $this->dailyMissionService->summaryForUser($user);

        if ($request->expectsJson()) {
            return response()->json([
                ...$dashboard,
                'daily_missions' => $dailyMissions,
            ]);
        }

        $profile = $user->studentProfile;

        return view('study-plans.dashboard', [
            'user' => $user,
            'firstName' => $user->firstName(),
            'profile' => $profile,
            'degreeProgram' => $profile?->degreeProgram,
            'summary' => $dashboard['summary'],
            'inProgressPlans' => $dashboard['in_progress_plans'],
            'completedPlans' => $dashboard['completed_plans'],
            'dueReviews' => $dashboard['due_reviews'],
            'upcomingReviews' => $dashboard['upcoming_reviews'],
            'reviewCalendar' => $dashboard['review_calendar'],
            'courseBreakdown' => $dashboard['course_breakdown'],
            'recentAttempts' => $dashboard['recent_attempts'],
            'availablePlans' => $dashboard['available_plans'],
            'dailyMissions' => $dailyMissions,
            'nextBadge' => collect($this->leaderboardService->studentBadgeShowcase($user, markNotified: false)['badges'])
                ->where('earned', false)
                ->sortByDesc('progress_percent')
                ->first(),
        ]);
    }
}
