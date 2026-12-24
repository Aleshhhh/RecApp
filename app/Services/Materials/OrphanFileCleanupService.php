<?php

declare(strict_types=1);

namespace App\Services\Materials;

use App\Contracts\FileStorageContract;
use App\Models\StoredFile;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class OrphanFileCleanupService
{
    /** @var list<string> */
    private const array STORAGE_PREFIXES = ['materials', 'community'];

    public function __construct(
        private readonly FileStorageContract $fileStorage,
        private readonly string $disk = 's3',
    ) {}

    /**
     * Detect and optionally remove unreferenced StoredFile records and S3-only
     * orphan objects older than the configured grace window.
     *
     * @return array{
     *     db_orphans_found: int,
     *     db_orphans_deleted: int,
     *     storage_orphans_found: int,
     *     storage_orphans_deleted: int,
     *     deleted_paths: list<string>
     * }
     */
    public function cleanup(int $graceMinutes = 60, bool $dryRun = false): array
    {
        $cutoff = now()->subMinutes(max(0, $graceMinutes));
        $cutoffTimestamp = $cutoff->getTimestamp();

        $dbOrphansFound = 0;
        $dbOrphansDeleted = 0;
        $storageOrphansFound = 0;
        $storageOrphansDeleted = 0;
        $deletedPaths = [];

        // Phase 1: Unreferenced StoredFile DB rows older than grace window (via v_stored_file_references)
        $query = StoredFile::query()
            ->where('created_at', '<=', $cutoff);

        if (DB::getDriverName() === 'pgsql') {
            $query->whereNotExists(static function (QueryBuilder $sub): void {
                $sub->selectRaw('1')
                    ->from('v_stored_file_references')
                    ->whereColumn('v_stored_file_references.stored_file_id', 'stored_files.id');
            });
        } else {
            $query->whereNotIn('id', static function (QueryBuilder $sub): void {
                $sub->select('stored_file_id')->from('materials');
            })
                ->whereNotIn('id', static function (QueryBuilder $sub): void {
                    $sub->select('stored_file_id')->from('threads')->whereNotNull('stored_file_id');
                })
                ->whereNotIn('id', static function (QueryBuilder $sub): void {
                    $sub->select('stored_file_id')->from('replies')->whereNotNull('stored_file_id');
                });
        }

        $query->orderBy('id')->chunkById(200, function ($orphanRecords) use (
            $dryRun,
            &$dbOrphansFound,
            &$dbOrphansDeleted,
            &$deletedPaths,
        ): void {
            foreach ($orphanRecords as $record) {
                $dbOrphansFound++;

                if ($dryRun) {
                    continue;
                }

                if ($this->fileStorage->exists($record->storage_path)) {
                    $this->fileStorage->delete($record->storage_path);
                }

                $storagePath = $record->storage_path;
                $record->delete();

                $deletedPaths[] = $storagePath;
                $dbOrphansDeleted++;
            }
        });

        // Phase 2: S3-only objects with no matching StoredFile row older than grace window
        /** @var list<string> $knownPathsList */
        $knownPathsList = DB::table('stored_files')
            ->pluck('storage_path')
            ->filter(static fn (mixed $path): bool => is_string($path))
            ->values()
            ->all();
        $knownPaths = array_flip($knownPathsList);

        $diskAdapter = Storage::disk($this->disk);

        foreach (self::STORAGE_PREFIXES as $prefix) {
            $files = $diskAdapter->files($prefix);

            foreach ($files as $path) {
                if (array_key_exists($path, $knownPaths)) {
                    continue;
                }

                if ($diskAdapter->lastModified($path) > $cutoffTimestamp) {
                    continue;
                }

                $storageOrphansFound++;

                if ($dryRun) {
                    continue;
                }

                $this->fileStorage->delete($path);
                $deletedPaths[] = $path;
                $storageOrphansDeleted++;
            }
        }

        return [
            'db_orphans_found' => $dbOrphansFound,
            'db_orphans_deleted' => $dbOrphansDeleted,
            'storage_orphans_found' => $storageOrphansFound,
            'storage_orphans_deleted' => $storageOrphansDeleted,
            'deleted_paths' => $deletedPaths,
        ];
    }
}
