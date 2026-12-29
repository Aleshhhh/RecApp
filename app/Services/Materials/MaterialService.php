<?php

declare(strict_types=1);

namespace App\Services\Materials;

use App\Contracts\EnrollmentCheckerContract;
use App\Contracts\FileStorageContract;
use App\Enums\MaterialType;
use App\Events\MaterialUploaded;
use App\Models\Course;
use App\Models\Material;
use App\Models\StoredFile;
use App\Models\StudyPlanItem;
use App\Models\User;
use App\Support\TextSearch;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class MaterialService
{
    public function __construct(
        private readonly FileStorageContract $fileStorage,
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    /**
     * Upload a didactic material atomically to Silo and PostgreSQL, cleaning up orphan
     * S3 objects on any DB failure (RNF-5.5), then dispatch MaterialUploaded.
     * A course holds each file once (ADR-027).
     *
     * @param  array{
     *     title: string,
     *     description?: string|null,
     *     type: string,
     *     academic_year: string
     * }  $attributes
     *
     * @throws ValidationException
     */
    public function upload(User $uploader, Course $course, array $attributes, UploadedFile $file): Material
    {
        if (! $course->is_active) {
            abort(403, 'Questo insegnamento non è attivo e non accetta caricamenti.');
        }

        if ($course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        if (! $uploader->isAdmin() && ! $this->enrollmentChecker->isEnrolled($uploader->id, $course->id)) {
            abort(403, 'Devi essere iscritto al corso per caricare materiali didattici.');
        }

        $this->refuseCopy($course, (string) hash_file('sha256', $file->getPathname())); // Before sending the file to Silo for nothing.

        $storedFileData = $this->fileStorage->store($file, $uploader->id, 'materials');

        try {
            $material = DB::transaction(function () use ($uploader, $course, $attributes, $storedFileData): Material {
                // Two students can send the same file at the same moment: one at a time for each course.
                Course::query()->whereKey($course->id)->lock('for no key update')->value('id');
                $this->refuseCopy($course, (string) $storedFileData->sha256Hash);

                $storedFile = StoredFile::createFromDto($storedFileData, $uploader->id);

                $description = isset($attributes['description']) && trim($attributes['description']) !== ''
                    ? trim($attributes['description'])
                    : null;

                return Material::query()->create([
                    'course_id' => $course->id,
                    'author_id' => $uploader->id,
                    'stored_file_id' => $storedFile->id,
                    'title' => trim($attributes['title']),
                    'description' => $description,
                    'type' => MaterialType::from($attributes['type']),
                    'academic_year' => trim($attributes['academic_year']),
                    'download_count' => 0,
                ]);
            });
        } catch (Throwable $exception) {
            $this->fileStorage->delete($storedFileData->storagePath);

            throw $exception;
        }

        MaterialUploaded::dispatch(
            $material->id,
            $course->id,
            $uploader->id,
            new DateTimeImmutable,
        );

        return $material->fresh(['course', 'author', 'storedFile']) ?? $material;
    }

    /**
     * "duplicate_of" is the material already there, so that the page can lead to it.
     *
     * @throws ValidationException
     */
    private function refuseCopy(Course $course, string $sha256): void
    {
        $twin = Material::query()
            ->with('author')
            ->forCourse($course->id)
            ->whereRelation('storedFile', 'sha256_hash', $sha256)
            ->oldest('id')
            ->first();

        if ($twin === null) {
            return;
        }

        throw ValidationException::withMessages([
            'file' => sprintf(
                'Questo file è già tra i materiali dell\'insegnamento: «%s», caricato da %s il %s. Non serve caricarlo di nuovo.',
                $twin->title,
                $twin->author->name ?? 'un utente eliminato',
                $twin->created_at?->format('d/m/Y'),
            ),
            'duplicate_of' => (string) $twin->id,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function delete(Material $material): void
    {
        $material->loadMissing('course.archive');

        if ($material->course !== null && $material->course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        if (StudyPlanItem::query()->where('material_id', $material->id)->exists()) {
            throw ValidationException::withMessages([
                'material' => 'Impossibile eliminare questo materiale perché è utilizzato in uno o più piani di studio.',
            ]);
        }

        DB::transaction(function () use ($material): void {
            $material->loadMissing('storedFile');
            $storedFile = $material->storedFile;
            $storagePath = $storedFile?->storage_path;

            $material->delete();

            if ($storedFile !== null) {
                $storedFile->delete();
            }

            if ($storagePath !== null) {
                DB::afterCommit(function () use ($storagePath): void {
                    $this->fileStorage->delete($storagePath);
                });
            }
        });
    }

    /**
     * @return Collection<int, Course>
     */
    public function accessibleCourses(User $user): Collection
    {
        return Course::accessibleFor($user, $this->enrollmentChecker);
    }

    /**
     * @param  array{
     *     course_id?: int|null,
     *     type?: string|null,
     *     academic_year?: string|null,
     *     q?: string|null,
     *     title?: string|null,
     *     author?: string|null,
     *     author_id?: int|null,
     *     date_from?: string|null,
     *     date_to?: string|null,
     *     min_rating?: int|null,
     *     sort?: string|null
     * }  $filters
     * @param  list<int>|null  $preResolvedCourseIds
     * @return LengthAwarePaginator<int, Material>
     */
    public function search(User $user, array $filters = [], int $perPage = 15, ?array $preResolvedCourseIds = null): LengthAwarePaginator
    {
        $requestedCourseId = $filters['course_id'] ?? null;
        $accessibleCourseIds = $preResolvedCourseIds ?? $this->resolveAccessibleCourseIds($user, $requestedCourseId);

        if ($accessibleCourseIds === []) {
            return Material::query()
                ->whereRaw('1 = 0')
                ->paginate($perPage);
        }

        $query = Material::query()
            ->whereIn('course_id', $accessibleCourseIds)
            ->with(['course.archive', 'author', 'storedFile'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        $rawType = $filters['type'] ?? null;
        $type = $rawType !== null ? MaterialType::tryFrom($rawType) : null;
        if ($type !== null) {
            $query->ofType($type);
        }

        $academicYear = isset($filters['academic_year']) ? trim($filters['academic_year']) : '';
        if ($academicYear !== '') {
            $query->forAcademicYear($academicYear);
        }

        TextSearch::apply($query, $filters['q'] ?? $filters['title'] ?? null, ['title', 'description']);

        $authorTerm = isset($filters['author']) ? trim($filters['author']) : '';
        if ($authorTerm !== '') {
            $query->whereHas('author', static fn (Builder $author) => TextSearch::apply($author, $authorTerm, ['name', 'username']));
        }

        if (isset($filters['author_id'])) {
            $query->where('author_id', $filters['author_id']);
        }

        $dateFrom = isset($filters['date_from']) ? trim($filters['date_from']) : '';
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $query->where('created_at', '>=', CarbonImmutable::createFromFormat('Y-m-d', $dateFrom)?->startOfDay());
        }

        $dateTo = isset($filters['date_to']) ? trim($filters['date_to']) : '';
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $query->where('created_at', '<=', CarbonImmutable::createFromFormat('Y-m-d', $dateTo)?->endOfDay());
        }

        $minRating = $filters['min_rating'] ?? null;
        if ($minRating !== null && $minRating >= 1 && $minRating <= 5) {
            $query->whereRaw(
                '(SELECT AVG(rating) FROM material_reviews WHERE material_reviews.material_id = materials.id) >= ?',
                [$minRating],
            );
        }

        $sort = $filters['sort'] ?? 'newest';

        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'downloads' => $query->orderByDesc('download_count')->orderByDesc('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            'rating' => $query->orderByRaw('reviews_avg_rating DESC NULLS LAST')->orderByDesc('reviews_count')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  list<int>|null  $preResolvedCourseIds
     * @return list<string>
     */
    public function distinctAcademicYears(User $user, ?int $courseId = null, ?array $preResolvedCourseIds = null): array
    {
        $accessibleCourseIds = $preResolvedCourseIds ?? $this->resolveAccessibleCourseIds($user, $courseId);

        if ($accessibleCourseIds === []) {
            return [];
        }

        return Material::query()
            ->whereIn('course_id', $accessibleCourseIds)
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year')
            ->filter(static fn (mixed $year): bool => is_string($year) && $year !== '')
            ->values()
            ->all();
    }

    /**
     * @return array{url: string, original_name: string, download_count: int}
     */
    public function downloadUrl(Material $material, int $expirationMinutes = 15): array
    {
        $material->loadMissing('storedFile');
        $storedFile = $material->storedFile;

        if ($storedFile === null) {
            abort(404, 'File associato al materiale non trovato.');
        }

        $material->increment('download_count');

        return [
            'url' => $this->fileStorage->temporaryUrl($storedFile->storage_path, $expirationMinutes, $storedFile->original_name),
            'original_name' => $storedFile->original_name,
            'download_count' => $material->download_count,
        ];
    }

    /**
     * @return list<int>
     */
    private function resolveAccessibleCourseIds(User $user, ?int $courseId): array
    {
        $accessibleIds = $this->accessibleCourses($user)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($courseId === null) {
            return $accessibleIds;
        }

        if (! in_array($courseId, $accessibleIds, true)) {
            abort(403, 'Non sei iscritto al corso selezionato.');
        }

        return [$courseId];
    }
}
