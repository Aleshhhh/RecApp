<?php

declare(strict_types=1);

use App\Contracts\DTO\StoredFileData;
use App\Enums\FileFormat;
use App\Enums\MaterialType;
use App\Models\Course;
use App\Models\Material;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('stored file casts enum, converts to DTO, and filters via scopes', function (): void {
    $uploader = User::factory()->create();
    $other = User::factory()->create();

    $pdf = StoredFile::factory()->create([
        'uploader_id' => $uploader->id,
        'original_name' => 'appunti-analisi.pdf',
        'size_bytes' => 2048,
        'page_count' => 12,
    ]);

    $png = StoredFile::factory()->format(FileFormat::Png)->create([
        'uploader_id' => $other->id,
    ]);

    $fresh = StoredFile::query()->findOrFail($pdf->id);
    $dto = $fresh->toDto();

    expect($fresh->format)->toBe(FileFormat::Pdf)
        ->and($fresh->size_bytes)->toBe(2048)
        ->and($fresh->page_count)->toBe(12)
        ->and($dto)->toBeInstanceOf(StoredFileData::class)
        ->and($dto->uuid)->toBe($fresh->uuid)
        ->and($dto->storagePath)->toBe($fresh->storage_path)
        ->and($dto->originalName)->toBe('appunti-analisi.pdf')
        ->and($dto->mimeType)->toBe('application/pdf')
        ->and($dto->format)->toBe(FileFormat::Pdf)
        ->and($dto->sizeBytes)->toBe(2048)
        ->and($dto->disk)->toBe('s3');

    expect(StoredFile::query()->ofFormat(FileFormat::Png)->pluck('id')->all())
        ->toBe([$png->id]);

    expect(StoredFile::query()->uploadedBy($uploader->id)->pluck('id')->all())
        ->toBe([$pdf->id]);
});

test('stored file enforces unique uuid constraint at database level', function (): void {
    $file = StoredFile::factory()->create();

    expect(fn () => StoredFile::factory()->create(['uuid' => $file->uuid]))
        ->toThrow(QueryException::class);
});

test('stored file enforces unique storage_path constraint at database level', function (): void {
    $file = StoredFile::factory()->create();

    expect(fn () => StoredFile::factory()->create(['storage_path' => $file->storage_path]))
        ->toThrow(QueryException::class);
});

test('stored file survives uploader deletion with null uploader_id', function (): void {
    $uploader = User::factory()->create();
    $file = StoredFile::factory()->create(['uploader_id' => $uploader->id]);

    $uploader->delete();

    expect(StoredFile::query()->findOrFail($file->id)->uploader_id)->toBeNull();
});

test('material casts enum, exposes relations, and filters via scopes', function (): void {
    $course = Course::factory()->create();
    $otherCourse = Course::factory()->create();
    $author = User::factory()->create();
    $storedFile = StoredFile::factory()->create(['uploader_id' => $author->id]);

    $handout = Material::factory()->ofType(MaterialType::Handouts)->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'stored_file_id' => $storedFile->id,
        'academic_year' => '2026/2027',
        'download_count' => 7,
    ]);

    Material::factory()->ofType(MaterialType::Notes)->create([
        'course_id' => $otherCourse->id,
        'academic_year' => '2025/2026',
    ]);

    $loaded = Material::query()->with(['course', 'author', 'storedFile'])->findOrFail($handout->id);

    expect($loaded->type)->toBe(MaterialType::Handouts)
        ->and($loaded->download_count)->toBe(7)
        ->and($loaded->course?->id)->toBe($course->id)
        ->and($loaded->author?->id)->toBe($author->id)
        ->and($loaded->storedFile?->id)->toBe($storedFile->id);

    expect($course->materials()->pluck('id')->all())->toBe([$handout->id]);
    expect(Material::query()->forCourse($course->id)->pluck('id')->all())->toBe([$handout->id]);
    expect(Material::query()->ofType(MaterialType::Handouts)->pluck('id')->all())->toBe([$handout->id]);
    expect(Material::query()->forAcademicYear('2026/2027')->pluck('id')->all())->toBe([$handout->id]);
    expect($storedFile->material()->first()?->id)->toBe($handout->id);
});

test('material enforces unique stored_file_id constraint at database level', function (): void {
    $storedFile = StoredFile::factory()->create();
    Material::factory()->create(['stored_file_id' => $storedFile->id]);

    expect(fn () => Material::factory()->create(['stored_file_id' => $storedFile->id]))
        ->toThrow(QueryException::class);
});

test('stored file cannot be deleted while referenced by a material', function (): void {
    $storedFile = StoredFile::factory()->create();
    Material::factory()->create(['stored_file_id' => $storedFile->id]);

    expect(fn () => $storedFile->delete())
        ->toThrow(QueryException::class);
});

test('material survives author deletion with null author_id and cascades on course deletion', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $storedFile = StoredFile::factory()->create(['uploader_id' => $author->id]);

    $material = Material::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'stored_file_id' => $storedFile->id,
    ]);

    $author->delete();
    expect(Material::query()->findOrFail($material->id)->author_id)->toBeNull();

    $course->delete();
    expect(Material::query()->whereKey($material->id)->exists())->toBeFalse();
});

test('strict lazy loading prevents N+1 queries on material collections', function (): void {
    Material::factory()->count(2)->create();

    $materials = Material::query()->get();

    expect(fn () => $materials->first()?->storedFile)
        ->toThrow(LazyLoadingViolationException::class);
});
