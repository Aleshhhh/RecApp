<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Materials\OrphanFileCleanupService;
use Illuminate\Console\Command;

final class CleanupOrphanStoredFilesCommand extends Command
{
    protected $signature = 'materials:cleanup-orphans
        {--minutes=60 : Periodo di grazia in minuti}
        {--dry-run : Mostra gli orfani senza eliminarli}';

    protected $description = 'Individua e rimuove i record StoredFile e gli oggetti Silo S3 orfani oltre il periodo di grazia.';

    public function handle(OrphanFileCleanupService $cleanupService): int
    {
        $minutesOption = $this->option('minutes');
        $graceMinutes = is_numeric($minutesOption) ? max(0, (int) $minutesOption) : 60;
        $dryRun = (bool) $this->option('dry-run');

        $report = $cleanupService->cleanup(graceMinutes: $graceMinutes, dryRun: $dryRun);

        $modeLabel = $dryRun ? '[DRY-RUN] ' : '';
        $this->info(sprintf(
            '%sOrfani DB trovati: %d (eliminati: %d) | Orfani S3 trovati: %d (eliminati: %d).',
            $modeLabel,
            $report['db_orphans_found'],
            $report['db_orphans_deleted'],
            $report['storage_orphans_found'],
            $report['storage_orphans_deleted'],
        ));

        return self::SUCCESS;
    }
}
