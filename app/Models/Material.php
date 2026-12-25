<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MaterialType;
use Carbon\CarbonImmutable;
use Database\Factories\MaterialFactory;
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
 * @property int $stored_file_id
 * @property string $title
 * @property string|null $description
 * @property MaterialType $type
 * @property string $academic_year
 * @property int $download_count
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'course_id',
    'author_id',
    'stored_file_id',
    'title',
    'description',
    'type',
    'academic_year',
    'download_count',
])]
class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course_id' => 'integer',
            'author_id' => 'integer',
            'stored_file_id' => 'integer',
            'type' => MaterialType::class,
            'download_count' => 'integer',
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
     * @return BelongsTo<StoredFile, $this>
     */
    public function storedFile(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class);
    }

    /**
     * @return HasMany<StudyPlanItem, $this>
     */
    public function studyPlanItems(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class);
    }

    /**
     * @return HasMany<MaterialReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(MaterialReview::class);
    }

    /**
     * @param  Builder<Material>  $query
     */
    #[Scope]
    protected function forCourse(Builder $query, int $courseId): void
    {
        $query->where('course_id', $courseId);
    }

    /**
     * @param  Builder<Material>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, MaterialType $type): void
    {
        $query->where('type', $type->value);
    }

    /**
     * @param  Builder<Material>  $query
     */
    #[Scope]
    protected function forAcademicYear(Builder $query, string $academicYear): void
    {
        $query->where('academic_year', $academicYear);
    }
}
