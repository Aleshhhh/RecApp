<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Contracts\DTO\StoredFileData;
use Illuminate\Http\UploadedFile;

interface FileStorageContract
{
    public function store(UploadedFile $file, int $uploaderId, string $directory = 'materials'): StoredFileData;

    /**
     * With a download name the link saves the file under that name instead of opening it inline.
     */
    public function temporaryUrl(string $storagePath, int $expirationMinutes = 15, ?string $downloadName = null): string;

    public function delete(string $storagePath): void;

    public function exists(string $storagePath): bool;

    /**
     * Zero when the PDF does not let anybody count them: damaged, or closed with a password.
     */
    public function pageCount(string $storagePath): int;
}
