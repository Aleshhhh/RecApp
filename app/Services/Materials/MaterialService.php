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
use DateTimeImmutable;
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
     *
     * @param  array{
     *     title: string,
     *     description?: string|null,
     *     type: string,
     *     academic_year: string
     * }  $attributes
     */
    public function upload(User $uploader, Course $course, array $attributes, UploadedFile $file): Material
    {
        if (! $course->is_active) {
            abort(403, 'Questo insegnamento non è attivo e non accetta caricamenti.');
        }

        if (! $uploader->isAdmin() && ! $this->enrollmentChecker->isEnrolled($uploader->id, $course->id)) {
            abort(403, 'Devi essere iscritto al corso per caricare materiali didattici.');
        }

        $realPath = $file->getRealPath();
        $sha256Hash = $realPath !== false ? hash_file('sha256', $realPath) : false;

        $storedFileData = $this->fileStorage->store($file, $uploader->id, 'materials');

        try {
            $material = DB::transaction(static function () use ($uploader, $course, $attributes, $storedFileData, $sha256Hash): Material {
                $storedFile = StoredFile::query()->create([
                    'uuid' => $storedFileData->uuid,
                    'uploader_id' => $uploader->id,
                    'disk' => $storedFileData->disk,
                    'storage_path' => $storedFileData->storagePath,
                    'original_name' => $storedFileData->originalName,
                    'mime_type' => $storedFileData->mimeType,
                    'format' => $storedFileData->format,
                    'size_bytes' => $storedFileData->sizeBytes,
                    'sha256_hash' => is_string($sha256Hash) ? $sha256Hash : null,
                ]);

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
     * @throws ValidationException
     */
    public function delete(Material $material): void
    {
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
}
