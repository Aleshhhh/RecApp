<?php

declare(strict_types=1);

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gamification\IndexLeaderboardRequest;
use App\Models\StudyPlan;
use App\Services\Gamification\DailyMissionService;
use App\Services\Gamification\LeaderboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class LeaderboardController extends Controller
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
        private readonly DailyMissionService $dailyMissionService,
    ) {}

    public function index(IndexLeaderboardRequest $request): View|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $general = $this->leaderboardService->generalLeaderboard();
        $accessiblePlans = $this->leaderboardService->accessibleStudyPlansForLeaderboard($user);

        $selectedPlan = null;
        $selectedPlanLeaderboard = null;
        $planQueryParam = $request->validated('plan');

        if (is_numeric($planQueryParam)) {
            $candidate = $this->leaderboardService->findPlanForLeaderboard((int) $planQueryParam);

            if ($candidate !== null && Gate::allows('view', $candidate)) {
                $selectedPlan = $candidate;
                $selectedPlanLeaderboard = $this->leaderboardService->studyPlanLeaderboard($candidate);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'general' => $general,
                'selected_plan' => $selectedPlanLeaderboard,
                'study_plans' => $accessiblePlans->map(static fn (StudyPlan $plan): array => [
                    'id' => $plan->id,
                    'title' => $plan->title,
                    'course_name' => $plan->course->name ?? 'Insegnamento',
                ])->values()->all(),
            ]);
        }

        return view('gamification.leaderboard', [
            'currentUser' => $user,
            'generalLeaderboard' => $general,
            'accessiblePlans' => $accessiblePlans,
            'selectedPlan' => $selectedPlan,
            'selectedPlanLeaderboard' => $selectedPlanLeaderboard,
            'activeTab' => $selectedPlanLeaderboard !== null ? 'plan' : 'general',
            'ownRank' => $user->isStudent() && ! in_array($user->id, array_column($general, 'user_id'), true)
                ? LeaderboardService::rankForUser($user)
                : null,
        ]);
    }

    public function studyPlan(Request $request, StudyPlan $studyPlan): View|JsonResponse
    {
        Gate::authorize('view', $studyPlan);

        $user = $this->authenticatedUser($request);
        $studyPlan->loadMissing('course');

        $selectedPlanLeaderboard = $this->leaderboardService->studyPlanLeaderboard($studyPlan);

        if ($request->expectsJson()) {
            return response()->json($selectedPlanLeaderboard);
        }

        return view('gamification.leaderboard', [
            'currentUser' => $user,
            'generalLeaderboard' => $this->leaderboardService->generalLeaderboard(),
            'accessiblePlans' => $this->leaderboardService->accessibleStudyPlansForLeaderboard($user),
            'selectedPlan' => $studyPlan,
            'selectedPlanLeaderboard' => $selectedPlanLeaderboard,
            'activeTab' => 'plan',
        ]);
    }

    public function badges(Request $request): View|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $showcase = $this->leaderboardService->studentBadgeShowcase($user, markNotified: true);
        $dailyMissions = $this->dailyMissionService->summaryForUser($user);

        if ($request->expectsJson()) {
            return response()->json([
                'total_points' => $user->total_points,
                'current_streak' => $user->activeStreak(),
                'longest_streak' => $user->longest_streak,
                'daily_missions' => $dailyMissions,
                ...$showcase,
            ]);
        }

        return view('gamification.badges', [
            'user' => $user,
            'showcase' => $showcase,
            'dailyMissions' => $dailyMissions,
        ]);
    }

    public function dailyMissions(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);

        return response()->json($this->dailyMissionService->summaryForUser($user));
    }
}
