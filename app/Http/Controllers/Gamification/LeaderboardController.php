<?php

declare(strict_types=1);

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\Gamification\LeaderboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class LeaderboardController extends Controller
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $general = $this->leaderboardService->generalLeaderboard();
        $accessiblePlans = $this->leaderboardService->accessibleStudyPlansForLeaderboard($user);

        $selectedPlan = null;
        $selectedPlanLeaderboard = null;
        $planQueryParam = $request->query('plan');

        if (is_numeric($planQueryParam)) {
            $candidate = StudyPlan::query()->with('course')->find((int) $planQueryParam);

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
        ]);
    }

    public function studyPlan(Request $request, StudyPlan $studyPlan): View|JsonResponse
    {
        Gate::authorize('view', $studyPlan);

        /** @var User $user */
        $user = $request->user();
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
        /** @var User $user */
        $user = $request->user();
        $showcase = $this->leaderboardService->studentBadgeShowcase($user, markNotified: true);

        if ($request->expectsJson()) {
            return response()->json([
                'total_points' => $user->total_points,
                'current_streak' => $user->current_streak,
                'longest_streak' => $user->longest_streak,
                ...$showcase,
            ]);
        }

        return view('gamification.badges', [
            'user' => $user,
            'showcase' => $showcase,
        ]);
    }
}
