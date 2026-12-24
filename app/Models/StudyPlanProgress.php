<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\StudyPlanProgressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $study_plan_id
 * @property int $user_id
 * @property float $completion_percentage
 * @property float|null $average_quiz_score
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $last_activity_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('study_plan_progresses')]
#[Fillable([
    'study_plan_id',
    'user_id',
    'completion_percentage',
    'average_quiz_score',
    'started_at',
    'completed_at',
    'last_activity_at',
])]
class StudyPlanProgress extends Model
{
    /** @use HasFactory<StudyPlanProgressFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'study_plan_id' => 'integer',
            'user_id' => 'integer',
            'completion_percentage' => 'float',
            'average_quiz_score' => 'float',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'last_activity_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<StudyPlan, $this>
     */
    public function studyPlan(): BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<StudyPlanItemState, $this>
     */
    public function itemStates(): HasMany
    {
        return $this->hasMany(StudyPlanItemState::class);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
