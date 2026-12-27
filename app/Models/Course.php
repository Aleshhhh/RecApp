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
use Illuminate\Database\Query\Builder as QueryBuilder;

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
 * @property-read DegreeProgram|null $degreeProgram
 * @property-read Collection<int, DegreeProgram> $degreePrograms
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
     * @return BelongsToMany<DegreeProgram, $this>
     */
    public function degreePrograms(): BelongsToMany
    {
        return $this->belongsToMany(DegreeProgram::class, 'course_degree_program')
            ->withTimestamps();
    }

    public function belongsToDegreeProgram(int $degreeProgramId): bool
    {
        if ($this->degree_program_id === $degreeProgramId) {
            return true;
        }

        if ($this->relationLoaded('degreePrograms')) {
            return $this->degreePrograms->contains('id', $degreeProgramId);
        }

        return $this->degreePrograms()
            ->whereKey($degreeProgramId)
            ->exists();
    }

    public function degreeProgramLabel(?int $preferredDegreeProgramId = null): string
    {
        $programs = $this->relationLoaded('degreePrograms')
            ? $this->degreePrograms
            : new Collection;

        if ($preferredDegreeProgramId !== null) {
            $preferred = $programs->firstWhere('id', $preferredDegreeProgramId);
            if ($preferred instanceof DegreeProgram) {
                return $preferred->name;
            }

            if ($this->degree_program_id === $preferredDegreeProgramId && $this->degreeProgram !== null) {
                return $this->degreeProgram->name;
            }
        }

        if ($programs->isNotEmpty()) {
            /** @var list<string> $names */
            $names = $programs
                ->sortBy('name')
                ->pluck('name')
                ->filter(static fn (mixed $name): bool => is_string($name) && $name !== '')
                ->unique()
                ->values()
                ->all();

            if ($names !== []) {
                return implode(' · ', $names);
            }
        }

        return $this->degreeProgram->name ?? 'Politecnico di Bari';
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
        $query->where(static function (Builder $subQuery) use ($degreeProgramId): void {
            $subQuery->where('courses.degree_program_id', $degreeProgramId)
                ->orWhereExists(static function (QueryBuilder $pivotQuery) use ($degreeProgramId): void {
                    $pivotQuery->selectRaw('1')
                        ->from('course_degree_program')
                        ->whereColumn('course_degree_program.course_id', 'courses.id')
                        ->where('course_degree_program.degree_program_id', $degreeProgramId);
                });
        });
    }

    /**
     * @param  Builder<Course>  $query
     */
    #[Scope]
    protected function forDegreeProgramYear(Builder $query, int $degreeProgramId, int $yearOfStudy, string $operator = '='): void
    {
        $query->forDegreeProgram($degreeProgramId)
            ->where(static function (Builder $yearQuery) use ($degreeProgramId, $yearOfStudy, $operator): void {
                $yearQuery->whereExists(static function (QueryBuilder $overrideQuery) use ($degreeProgramId, $yearOfStudy, $operator): void {
                    $overrideQuery->selectRaw('1')
                        ->from('course_program_years')
                        ->whereColumn('course_program_years.course_id', 'courses.id')
                        ->where('course_program_years.degree_program_id', $degreeProgramId)
                        ->where('course_program_years.year_of_study', $operator, $yearOfStudy);
                })->orWhere(static function (Builder $fallbackQuery) use ($degreeProgramId, $yearOfStudy, $operator): void {
                    $fallbackQuery->whereNotExists(static function (QueryBuilder $noOverrideQuery) use ($degreeProgramId): void {
                        $noOverrideQuery->selectRaw('1')
                            ->from('course_program_years')
                            ->whereColumn('course_program_years.course_id', 'courses.id')
                            ->where('course_program_years.degree_program_id', $degreeProgramId);
                    })->where('courses.year_of_study', $operator, $yearOfStudy);
                });
            });
    }

    /**
     * @return Collection<int, Course>
     */
    public static function accessibleFor(
        User $user,
        EnrollmentCheckerContract $enrollmentChecker,
        bool $includeArchived = true,
    ): Collection {
        $query = Course::query()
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
