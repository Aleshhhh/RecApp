<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Http\Controllers\Controller;
use App\Models\DegreeProgram;
use App\Models\User;
use App\Services\StudyPlans\LearningDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly LearningDashboardService $dashboardService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('studentProfile');

        $dashboard = $this->dashboardService->forUser($user);

        if ($request->expectsJson()) {
            return response()->json($dashboard);
        }

        $firstName = explode(' ', trim($user->name), 2)[0];
        $profile = $user->studentProfile;
        $degreeProgram = $profile?->degree_program_id !== null
            ? DegreeProgram::query()->find($profile->degree_program_id)
            : null;

        return view('study-plans.dashboard', [
            'user' => $user,
            'firstName' => $firstName !== '' ? $firstName : $user->username,
            'profile' => $profile,
            'degreeProgram' => $degreeProgram,
            'summary' => $dashboard['summary'],
            'inProgressPlans' => $dashboard['in_progress_plans'],
            'completedPlans' => $dashboard['completed_plans'],
            'dueReviews' => $dashboard['due_reviews'],
            'upcomingReviews' => $dashboard['upcoming_reviews'],
            'courseBreakdown' => $dashboard['course_breakdown'],
            'recentAttempts' => $dashboard['recent_attempts'],
            'availablePlans' => $dashboard['available_plans'],
        ]);
    }
}
