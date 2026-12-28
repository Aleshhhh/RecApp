<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\StudyPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $course_id
 * @property int|null $author_id
 * @property int|null $source_study_plan_id
 * @property string $title
 * @property string|null $description
 * @property bool $spaced_retrieval_enabled
 * @property bool $is_public
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'course_id',
    'author_id',
    'source_study_plan_id',
    'title',
    'description',
    'spaced_retrieval_enabled',
    'is_public',
])]
class StudyPlan extends Model
{
    /** @use HasFactory<StudyPlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course_id' => 'integer',
            'author_id' => 'integer',
            'source_study_plan_id' => 'integer',
            'spaced_retrieval_enabled' => 'boolean',
            'is_public' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<StudyPlan, $this>
     */
    public function sourcePlan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_study_plan_id');
    }

    /**
     * The students who imported a plan share its leaderboard: when it goes away, the oldest copy takes its place.
     */
    protected static function booted(): void
    {
        static::deleting(static function (StudyPlan $plan): void {
            $oldestCopyId = $plan->clonedPlans()->min('id');

            if ($oldestCopyId !== null) {
                $plan->clonedPlans()->whereKeyNot($oldestCopyId)->update(['source_study_plan_id' => $oldestCopyId]);
            }
        });
    }

    /**
     * @return HasMany<StudyPlan, $this>
     */
    public function clonedPlans(): HasMany
    {
        return $this->hasMany(self::class, 'source_study_plan_id');
    }

    /**
     * @return HasMany<StudyPlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class)->orderBy('position');
    }

    /**
     * @return HasMany<StudyPlanProgress, $this>
     */
    public function progresses(): HasMany
    {
        return $this->hasMany(StudyPlanProgress::class);
    }

    /**
     * @return HasMany<StudyPlanReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(StudyPlanReview::class);
    }

    /**
     * @param  Builder<StudyPlan>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_public', true);
    }

    /**
     * Public plans plus the viewer's own private ones; admins can open every plan.
     *
     * @param  Builder<StudyPlan>  $query
     */
    #[Scope]
    protected function openableBy(Builder $query, User $viewer): void
    {
        if (! $viewer->isAdmin()) {
            $query->where(static function (Builder $openable) use ($viewer): void {
                $openable->where('is_public', true)->orWhere('author_id', $viewer->id);
            });
        }
    }

    /**
     * @param  Builder<StudyPlan>  $query
     */
    #[Scope]
    protected function forCourse(Builder $query, int $courseId): void
    {
        $query->where('course_id', $courseId);
    }
}
