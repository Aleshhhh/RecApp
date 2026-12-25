<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\EnrollmentCheckerContract;
use Carbon\CarbonImmutable;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $degree_program_id
 * @property string $code
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $credits
 * @property int $year_of_study
 * @property int $semester
 * @property string|null $professor_name
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'degree_program_id',
    'code',
    'name',
    'slug',
    'description',
    'credits',
    'year_of_study',
    'semester',
    'professor_name',
    'is_active',
])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'degree_program_id' => 'integer',
            'credits' => 'integer',
            'year_of_study' => 'integer',
            'semester' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DegreeProgram, $this>
     */
    public function degreeProgram(): BelongsTo
    {
        return $this->belongsTo(DegreeProgram::class);
    }

    /**
     * @return HasMany<CourseEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollments')
            ->withPivot(['is_elective', 'enrolled_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Material, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    /**
     * @return HasMany<StudyPlan, $this>
     */
    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class);
    }

    /**
     * @return HasMany<Thread, $this>
     */
    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    /**
     * @return HasOne<CourseArchive, $this>
     */
    public function archive(): HasOne
    {
        return $this->hasOne(CourseArchive::class);
    }

    public function isArchived(): bool
    {
        if ($this->relationLoaded('archive')) {
            return $this->archive !== null;
        }

        return $this->archive()->exists();
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function notArchived(Builder $query): void
    {
        $query->whereDoesntHave('archive');
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->whereHas('archive');
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function forDegreeProgram(Builder $query, int $degreeProgramId): void
    {
        $query->where('degree_program_id', $degreeProgramId);
    }

    /**
     * @return Collection<int, Course>
     */
    public static function accessibleFor(
        User $user,
        EnrollmentCheckerContract $enrollmentChecker,
        bool $includeArchived = true,
    ): Collection {
        $query = self::query()
            ->active()
            ->with('archive')
            ->orderBy('name');

        if (! $includeArchived) {
            $query->notArchived();
        }

        if (! $user->isAdmin()) {
            $enrolledIds = $enrollmentChecker->enrolledCourseIds($user->id);

            if ($enrolledIds === []) {
                return new Collection;
            }

            $query->whereIn('id', $enrolledIds);
        }

        return $query->get();
    }
}
