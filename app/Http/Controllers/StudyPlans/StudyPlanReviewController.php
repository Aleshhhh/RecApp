<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudyPlans\DeleteStudyPlanReviewRequest;
use App\Http\Requests\StudyPlans\StoreStudyPlanReviewRequest;
use App\Models\StudyPlan;
use App\Models\StudyPlanReview;
use App\Services\StudyPlans\StudyPlanReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class StudyPlanReviewController extends Controller
{
    public function __construct(
        private readonly StudyPlanReviewService $reviewService,
    ) {}

    public function index(Request $request, StudyPlan $studyPlan): View|JsonResponse
    {
        Gate::authorize('view', $studyPlan);

        $user = $this->authenticatedUser($request);
        $studyPlan->load(['course.archive', 'author']);

        $summary = $this->reviewService->summaryForStudyPlan($studyPlan, $user);
        $eligibility = $this->reviewService->eligibility($user, $studyPlan);
        $isArchived = $eligibility['canonical_plan']->course?->isArchived() === true;

        if ($request->expectsJson()) {
            return response()->json([
                'study_plan_id' => $eligibility['canonical_plan']->id,
                'average_rating' => $summary['average_rating'],
                'ratings_count' => $summary['ratings_count'],
                'reviews_count' => $summary['reviews_count'],
                'distribution' => $summary['distribution'],
                'can_review' => $eligibility['can_review'],
                'has_imported' => $eligibility['has_imported'],
                'completion_percentage' => $eligibility['completion_percentage'],
                'eligibility_reason' => $eligibility['reason'],
                'is_archived' => $isArchived,
                'user_review' => $summary['user_review'],
                'reviews' => $summary['reviews'],
            ]);
        }

        return view('study-plans.reviews', [
            'user' => $user,
            'studyPlan' => $studyPlan,
            'canonicalPlan' => $eligibility['canonical_plan'],
            'summary' => $summary,
            'eligibility' => $eligibility,
            'isArchived' => $isArchived,
        ]);
    }

    public function store(StoreStudyPlanReviewRequest $request, StudyPlan $studyPlan): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $rawRating = $request->validated('rating');
        $rating = is_numeric($rawRating) ? (int) $rawRating : null;
        $rawComment = $request->validated('comment');
        $comment = is_string($rawComment) ? $rawComment : null;

        $result = $this->reviewService->upsert($user, $studyPlan, $rating, $comment);
        $review = $result['review'];

        if ($request->expectsJson()) {
            return response()->json([
                'review_id' => $review->id,
                'study_plan_id' => $review->study_plan_id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created' => $result['created'],
            ], $result['created'] ? 201 : 200);
        }

        return redirect()
            ->route('study-plans.reviews.index', $studyPlan)
            ->with('success', $result['created']
                ? 'Recensione pubblicata con successo!'
                : 'Recensione aggiornata con successo!');
    }

    public function destroy(DeleteStudyPlanReviewRequest $request, StudyPlan $studyPlan, StudyPlanReview $review): RedirectResponse|JsonResponse
    {
        $this->reviewService->delete($review);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()
            ->route('study-plans.reviews.index', $studyPlan)
            ->with('success', 'Recensione eliminata.');
    }
}
