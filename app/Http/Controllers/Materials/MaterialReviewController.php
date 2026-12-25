<?php

declare(strict_types=1);

namespace App\Http\Controllers\Materials;

use App\Http\Controllers\Controller;
use App\Http\Requests\Materials\DeleteMaterialReviewRequest;
use App\Http\Requests\Materials\StoreMaterialReviewRequest;
use App\Models\Material;
use App\Models\MaterialReview;
use App\Services\Materials\MaterialReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MaterialReviewController extends Controller
{
    public function __construct(
        private readonly MaterialReviewService $reviewService,
    ) {}

    public function index(Request $request, Material $material): View|JsonResponse
    {
        Gate::authorize('view', $material);

        $user = $this->authenticatedUser($request);
        $material->load(['course.archive', 'author', 'storedFile']);

        $summary = $this->reviewService->summaryForMaterial($material, $user);
        $isArchived = $material->course !== null && $material->course->isArchived();
        $canReview = Gate::allows('create', [MaterialReview::class, $material]);

        if ($request->expectsJson()) {
            return response()->json([
                'material_id' => $material->id,
                'average_rating' => $summary['average_rating'],
                'reviews_count' => $summary['reviews_count'],
                'distribution' => $summary['distribution'],
                'can_review' => $canReview,
                'is_archived' => $isArchived,
                'user_review' => $summary['user_review'],
                'reviews' => $summary['reviews'],
            ]);
        }

        return view('materials.reviews', [
            'user' => $user,
            'material' => $material,
            'summary' => $summary,
            'isArchived' => $isArchived,
            'canReview' => $canReview,
        ]);
    }

    public function store(StoreMaterialReviewRequest $request, Material $material): RedirectResponse|JsonResponse
    {
        $user = $this->authenticatedUser($request);
        $rating = (int) $request->validated('rating');
        $rawComment = $request->validated('comment');
        $comment = is_string($rawComment) ? $rawComment : null;

        $result = $this->reviewService->upsert($user, $material, $rating, $comment);
        $review = $result['review'];

        if ($request->expectsJson()) {
            return response()->json([
                'review_id' => $review->id,
                'material_id' => $review->material_id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created' => $result['created'],
            ], $result['created'] ? 201 : 200);
        }

        return redirect()
            ->route('materials.reviews.index', $material)
            ->with('success', $result['created']
                ? 'Valutazione pubblicata con successo!'
                : 'Valutazione aggiornata con successo!');
    }

    public function destroy(DeleteMaterialReviewRequest $request, Material $material, MaterialReview $review): RedirectResponse|JsonResponse
    {
        $this->reviewService->delete($review);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()
            ->route('materials.reviews.index', $material)
            ->with('success', 'Valutazione eliminata.');
    }
}
