<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Contracts\DTO\StoredFileData;
use Illuminate\Http\UploadedFile;

interface FileStorageContract
{
    public function store(UploadedFile $file, int $uploaderId, string $directory = 'materials'): StoredFileData;

    public function temporaryUrl(string $storagePath, int $expirationMinutes = 15): string;

    public function delete(string $storagePath): void;

    public function exists(string $storagePath): bool;
}
