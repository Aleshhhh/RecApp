<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StudyItemStatus;
use Carbon\CarbonImmutable;
use Database\Factories\StudyPlanItemStateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $study_plan_progress_id
 * @property int $study_plan_item_id
 * @property StudyItemStatus $status
 * @property int $last_page_viewed
 * @property int $consecutive_quiz_passes
 * @property CarbonImmutable|null $unlocked_at
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $next_review_date
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'study_plan_progress_id',
    'study_plan_item_id',
    'status',
    'last_page_viewed',
    'consecutive_quiz_passes',
    'unlocked_at',
    'completed_at',
    'next_review_date',
])]
class StudyPlanItemState extends Model
{
    /** @use HasFactory<StudyPlanItemStateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'study_plan_progress_id' => 'integer',
            'study_plan_item_id' => 'integer',
            'status' => StudyItemStatus::class,
            'last_page_viewed' => 'integer',
            'consecutive_quiz_passes' => 'integer',
            'unlocked_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'next_review_date' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<StudyPlanProgress, $this>
     */
    public function progress(): BelongsTo
    {
        return $this->belongsTo(StudyPlanProgress::class, 'study_plan_progress_id');
    }

    /**
     * @return BelongsTo<StudyPlanItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(StudyPlanItem::class, 'study_plan_item_id');
    }

    public function isLocked(): bool
    {
        return $this->status === StudyItemStatus::Locked;
    }

    public function isUnlocked(): bool
    {
        return $this->status === StudyItemStatus::Unlocked;
    }

    public function isCompleted(): bool
    {
        return $this->status === StudyItemStatus::Completed;
    }

    /**
     * Students read the review as a day, so it is due from that morning, not from the hour of the last quiz.
     */
    public function isReviewDue(): bool
    {
        return $this->next_review_date?->lessThanOrEqualTo(now()->endOfDay()) === true;
    }

    /**
     * @param  Builder<StudyPlanItemState>  $query
     */
    #[Scope]
    protected function dueForReview(Builder $query): void
    {
        $query->whereNotNull('next_review_date')
            ->where('next_review_date', '<=', now()->endOfDay());
    }
}
