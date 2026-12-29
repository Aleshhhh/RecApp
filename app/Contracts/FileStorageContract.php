<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Contracts\DTO\StoredFileData;
use Illuminate\Http\UploadedFile;

interface FileStorageContract
{
    /** A PDF that declares more pages than this is not believed, and nobody can save a page beyond it. */
    public const int MAX_PAGES = 10000;

    public function store(UploadedFile $file, int $uploaderId, string $directory = 'materials'): StoredFileData;

    /**
     * With a download name the link saves the file under that name instead of opening it inline.
     */
    public function temporaryUrl(string $storagePath, int $expirationMinutes = 15, ?string $downloadName = null): string;

    public function delete(string $storagePath): void;

    public function exists(string $storagePath): bool;

    /**
     * Zero when the PDF does not let anybody count them: damaged, made to deceive, or closed with a password.
     */
    public function pageCount(string $storagePath): int;

    /**
     * The text of each page of a PDF, the empty ones included. Empty when there is nothing to read: the pages are
     * photographs, or the file is damaged or closed with a password.
     *
     * @return list<string>
     */
    public function pageTexts(string $storagePath): array;
}
