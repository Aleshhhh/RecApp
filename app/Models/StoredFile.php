<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\DTO\StoredFileData;
use App\Enums\FileFormat;
use Carbon\CarbonImmutable;
use Database\Factories\StoredFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $uuid
 * @property int|null $uploader_id
 * @property string $disk
 * @property string $storage_path
 * @property string $original_name
 * @property-read string $mime_type
 * @property FileFormat $format
 * @property int $size_bytes
 * @property int|null $page_count
 * @property string|null $sha256_hash
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'uuid',
    'uploader_id',
    'disk',
    'storage_path',
    'original_name',
    'format',
    'size_bytes',
    'page_count',
    'sha256_hash',
])]
#[Hidden(['disk', 'storage_path', 'sha256_hash'])]
class StoredFile extends Model
{
    /** @use HasFactory<StoredFileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uploader_id' => 'integer',
            'format' => FileFormat::class,
            'size_bytes' => 'integer',
            'page_count' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * Derived from format enum (3NF — eliminates transitive format -> mime_type dependency).
     *
     * @return Attribute<string, never>
     */
    protected function mimeType(): Attribute
    {
        return Attribute::get(fn (): string => $this->format->mimeType());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }

    /**
     * @return HasOne<Material, $this>
     */
    public function material(): HasOne
    {
        return $this->hasOne(Material::class);
    }

    /**
     * @return HasMany<Thread, $this>
     */
    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    /**
     * @return HasMany<Reply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    public static function createFromDto(StoredFileData $data, int $uploaderId): self
    {
        return self::query()->create([
            'uuid' => $data->uuid,
            'uploader_id' => $uploaderId,
            'disk' => $data->disk,
            'storage_path' => $data->storagePath,
            'original_name' => $data->originalName,
            'format' => $data->format,
            'size_bytes' => $data->sizeBytes,
            'page_count' => $data->pageCount,
            'sha256_hash' => $data->sha256Hash,
        ]);
    }

    public function toDto(): StoredFileData
    {
        return new StoredFileData(
            uuid: $this->uuid,
            storagePath: $this->storage_path,
            originalName: $this->original_name,
            mimeType: $this->format->mimeType(),
            format: $this->format,
            sizeBytes: $this->size_bytes,
            disk: $this->disk,
            sha256Hash: $this->sha256_hash,
            pageCount: $this->page_count,
        );
    }

    /**
     * @param  Builder<StoredFile>  $query
     */
    #[Scope]
    protected function ofFormat(Builder $query, FileFormat $format): void
    {
        $query->where('format', $format->value);
    }

    /**
     * @param  Builder<StoredFile>  $query
     */
    #[Scope]
    protected function uploadedBy(Builder $query, int $userId): void
    {
        $query->where('uploader_id', $userId);
    }
}
