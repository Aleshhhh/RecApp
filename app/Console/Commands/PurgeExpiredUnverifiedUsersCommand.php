<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Identity\RegistrationService;
use Illuminate\Console\Command;

final class PurgeExpiredUnverifiedUsersCommand extends Command
{
    protected $signature = 'identity:purge-unverified';

    protected $description = 'Elimina definitivamente (hard delete) gli account non verificati oltre la finestra di 30 minuti.';

    public function handle(RegistrationService $registrationService): int
    {
        $deletedCount = $registrationService->purgeExpiredUnverifiedUsers();

        $this->info(sprintf('Account non verificati eliminati definitivamente: %d.', $deletedCount));

        return self::SUCCESS;
    }
}
