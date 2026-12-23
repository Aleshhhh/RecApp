<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudyPlans;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudyPlans\RecordPageProgressRequest;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\User;
use App\Services\StudyPlans\StudyProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class StudyPlanPlayerController extends Controller
{
    public function __construct(
        private readonly StudyProgressService $progressService,
    ) {}

    public function show(Request $request, StudyPlan $studyPlan): View
    {
        Gate::authorize('view', $studyPlan);

        /** @var User $user */
        $user = $request->user();

        $studyPlan->load([
            'course',
            'author',
            'items.material.storedFile',
            'items.quiz.questions',
        ]);

        $progress = $this->progressService->ensureProgress($user, $studyPlan);
        $statesByItem = $progress->itemStates->keyBy('study_plan_item_id');

        $requestedItemId = is_numeric($request->query('item')) ? (int) $request->query('item') : null;
        $activeItem = null;

        if ($requestedItemId !== null) {
            $candidate = $studyPlan->items->firstWhere('id', $requestedItemId);
            if ($candidate !== null && isset($statesByItem[$candidate->id]) && ! $statesByItem[$candidate->id]->isLocked()) {
                $activeItem = $candidate;
            }
        }

        if ($activeItem === null) {
            $activeItem = $studyPlan->items->first(
                static fn (StudyPlanItem $item): bool => isset($statesByItem[$item->id]) && $statesByItem[$item->id]->isUnlocked()
            ) ?? $studyPlan->items->first();
        }

        return view('study-plans.player', [
            'studyPlan' => $studyPlan,
            'progress' => $progress,
            'statesByItem' => $statesByItem,
            'activeItem' => $activeItem,
        ]);
    }

    public function pdfUrl(Request $request, StudyPlan $studyPlan, StudyPlanItem $item): JsonResponse
    {
        Gate::authorize('view', $studyPlan);

        /** @var User $user */
        $user = $request->user();

        $url = $this->progressService->temporaryPdfUrl($user, $studyPlan, $item);

        return response()->json([
            'item_id' => $item->id,
            'url' => $url,
        ]);
    }

    public function updatePage(RecordPageProgressRequest $request, StudyPlan $studyPlan, StudyPlanItem $item): JsonResponse
    {
        Gate::authorize('view', $studyPlan);

        /** @var User $user */
        $user = $request->user();
        $page = (int) $request->validated('page');

        $state = $this->progressService->recordPageProgress($user, $studyPlan, $item, $page);

        return response()->json([
            'item_id' => $item->id,
            'status' => $state->status->value,
            'last_page_viewed' => $state->last_page_viewed,
        ]);
    }

    public function completeItem(Request $request, StudyPlan $studyPlan, StudyPlanItem $item): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $studyPlan);

        /** @var User $user */
        $user = $request->user();
        $reachedPage = is_numeric($request->input('page')) ? max(1, (int) $request->input('page')) : null;

        $result = $this->progressService->completeItem($user, $studyPlan, $item, $reachedPage);

        if ($request->expectsJson()) {
            return response()->json([
                'item_id' => $item->id,
                'status' => $result['state']->status->value,
                'completion_percentage' => $result['progress']->completion_percentage,
                'next_unlocked_item_id' => $result['next_unlocked_item_id'],
                'plan_completed' => $result['progress']->isCompleted(),
                'newly_completed' => $result['newly_completed'],
            ]);
        }

        $redirectParams = ['studyPlan' => $studyPlan];
        if ($result['next_unlocked_item_id'] !== null) {
            $redirectParams['item'] = $result['next_unlocked_item_id'];
        }

        return redirect()
            ->route('study-plans.show', $redirectParams)
            ->with('success', $result['newly_completed']
                ? 'File completato! Passaggio successivo sbloccato.'
                : 'Questo file era già stato completato.');
    }
}
