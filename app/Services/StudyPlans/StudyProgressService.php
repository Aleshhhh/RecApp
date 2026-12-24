<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\FileStorageContract;
use App\Enums\StudyItemStatus;
use App\Events\StudyFileCompleted;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class StudyProgressService
{
    public function __construct(
        private readonly StudyPlanService $studyPlanService,
        private readonly FileStorageContract $fileStorage,
    ) {}

    public function ensureProgress(User $student, StudyPlan $plan, bool $withStates = true): StudyPlanProgress
    {
        return $this->studyPlanService->startProgress($student, $plan, $withStates);
    }

    /**
     * Load all eager relations and resolve the active unlocked item for the player view.
     *
     * @return array{
     *     studyPlan: StudyPlan,
     *     progress: StudyPlanProgress,
     *     statesByItem: Collection<int, StudyPlanItemState>,
     *     activeItem: StudyPlanItem|null
     * }
     */
    public function loadPlayerState(User $user, StudyPlan $studyPlan, ?int $requestedItemId = null): array
    {
        $studyPlan->load([
            'course',
            'author',
            'items.material.storedFile',
            'items.quiz.questions.questionOptions',
        ]);

        $progress = $this->ensureProgress($user, $studyPlan, withStates: true);
        /** @var Collection<int, StudyPlanItemState> $statesByItem */
        $statesByItem = $progress->itemStates->keyBy('study_plan_item_id');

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

        return [
            'studyPlan' => $studyPlan,
            'progress' => $progress,
            'statesByItem' => $statesByItem,
            'activeItem' => $activeItem,
        ];
    }

    public function assertItemAccessible(User $student, StudyPlan $plan, StudyPlanItem $item): StudyPlanItemState
    {
        if ($item->study_plan_id !== $plan->id) {
            abort(404, 'Elemento del piano di studio non trovato.');
        }

        $progress = $this->ensureProgress($student, $plan, withStates: false);

        $state = StudyPlanItemState::query()
            ->where('study_plan_progress_id', $progress->id)
            ->where('study_plan_item_id', $item->id)
            ->firstOrFail();

        if ($state->isLocked()) {
            abort(403, 'Questo file è ancora bloccato: completa prima il passaggio precedente.');
        }

        return $state;
    }

    public function temporaryPdfUrl(User $student, StudyPlan $plan, StudyPlanItem $item, int $expirationMinutes = 15): string
    {
        $this->assertItemAccessible($student, $plan, $item);

        $item->loadMissing('material.storedFile');

        $storedFile = $item->material?->storedFile;

        if ($storedFile === null) {
            abort(404, 'File associato al materiale non trovato.');
        }

        return $this->fileStorage->temporaryUrl($storedFile->storage_path, $expirationMinutes);
    }

    public function recordPageProgress(User $student, StudyPlan $plan, StudyPlanItem $item, int $pageNumber): StudyPlanItemState
    {
        $state = $this->assertItemAccessible($student, $plan, $item);

        return DB::transaction(function () use ($state, $pageNumber): StudyPlanItemState {
            $lockedState = StudyPlanItemState::query()
                ->whereKey($state->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedState->update([
                'last_page_viewed' => max($lockedState->last_page_viewed, $pageNumber),
            ]);

            StudyPlanProgress::query()
                ->whereKey($lockedState->study_plan_progress_id)
                ->update(['last_activity_at' => now()]);

            return $lockedState->fresh() ?? $lockedState;
        });
    }

    /**
     * Atomically mark an unlocked item completed, unlock the next sequential item,
     * recalculate completion percentage, and dispatch StudyFileCompleted once.
     *
     * @return array{
     *     state: StudyPlanItemState,
     *     next_unlocked_item_id: int|null,
     *     progress: StudyPlanProgress,
     *     newly_completed: bool
     * }
     */
    public function completeItem(User $student, StudyPlan $plan, StudyPlanItem $item, ?int $reachedPage = null): array
    {
        if ($item->study_plan_id !== $plan->id) {
            abort(404, 'Elemento del piano di studio non trovato.');
        }

        $progress = $this->ensureProgress($student, $plan, withStates: false);

        $result = DB::transaction(function () use ($progress, $plan, $item, $reachedPage): array {
            $lockedProgress = StudyPlanProgress::query()
                ->whereKey($progress->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedState = StudyPlanItemState::query()
                ->where('study_plan_progress_id', $lockedProgress->id)
                ->where('study_plan_item_id', $item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedState->isLocked()) {
                abort(403, 'Non puoi completare un file ancora bloccato.');
            }

            if ($lockedState->isCompleted()) {
                return [
                    'state' => $lockedState,
                    'next_unlocked_item_id' => null,
                    'progress' => $lockedProgress,
                    'newly_completed' => false,
                ];
            }

            $now = now();

            $lockedState->update([
                'status' => StudyItemStatus::Completed,
                'completed_at' => $now,
                'last_page_viewed' => $reachedPage !== null
                    ? max($lockedState->last_page_viewed, $reachedPage)
                    : $lockedState->last_page_viewed,
            ]);

            $nextUnlockedItemId = null;
            $nextItem = StudyPlanItem::query()
                ->where('study_plan_id', $plan->id)
                ->where('position', '>', $item->position)
                ->orderBy('position')
                ->first();

            if ($nextItem !== null) {
                $nextState = StudyPlanItemState::query()
                    ->where('study_plan_progress_id', $lockedProgress->id)
                    ->where('study_plan_item_id', $nextItem->id)
                    ->lockForUpdate()
                    ->first();

                if ($nextState !== null && $nextState->isLocked()) {
                    $nextState->update([
                        'status' => StudyItemStatus::Unlocked,
                        'unlocked_at' => $now,
                    ]);
                    $nextUnlockedItemId = $nextItem->id;
                }
            }

            $stateCounts = StudyPlanItemState::query()
                ->where('study_plan_progress_id', $lockedProgress->id)
                ->selectRaw('COUNT(*) AS total_items, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed_items', [StudyItemStatus::Completed->value])
                ->first();

            $totalItems = (int) ($stateCounts?->getAttribute('total_items') ?? 0);
            $completedItems = (int) ($stateCounts?->getAttribute('completed_items') ?? 0);

            $percentage = $totalItems > 0
                ? round(($completedItems / $totalItems) * 100, 2)
                : 0.0;

            $lockedProgress->update([
                'completion_percentage' => $percentage,
                'completed_at' => $percentage >= 100.0 ? ($lockedProgress->completed_at ?? $now) : null,
                'last_activity_at' => $now,
            ]);

            return [
                'state' => $lockedState->fresh() ?? $lockedState,
                'next_unlocked_item_id' => $nextUnlockedItemId,
                'progress' => $lockedProgress->fresh() ?? $lockedProgress,
                'newly_completed' => true,
            ];
        });

        if ($result['newly_completed']) {
            StudyFileCompleted::dispatch(
                $student->id,
                $plan->id,
                $item->id,
                new DateTimeImmutable,
            );
        }

        return $result;
    }
}
