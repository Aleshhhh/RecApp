<?php

declare(strict_types=1);

namespace App\Contracts\DTO;

use App\Enums\FileFormat;

final readonly class StoredFileData
{
    public function __construct(
        public string $uuid,
        public string $storagePath,
        public string $originalName,
        public string $mimeType,
        public FileFormat $format,
        public int $sizeBytes,
        public string $disk = 's3',
        public ?string $sha256Hash = null,
        public ?int $pageCount = null,
    ) {}
}
