<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Gamification\DailyMissionService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class AssignDailyMissionsCommand extends Command
{
    protected $signature = 'gamification:assign-daily-missions
        {--date= : Data di riferimento YYYY-MM-DD (timezone Europe/Rome)}';

    protected $description = 'Assegna automaticamente le missioni giornaliere agli studenti attivi per la data indicata (RF-6.6).';

    public function handle(DailyMissionService $dailyMissionService): int
    {
        $rawDate = $this->option('date');
        $targetDate = null;

        if ($rawDate !== null && $rawDate !== '') {
            $dateString = (string) $rawDate;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString) !== 1) {
                $this->error('Formato data non valido. Usa YYYY-MM-DD.');

                return self::FAILURE;
            }

            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $dateString, DailyMissionService::ROME_TIMEZONE);
            if ($parsed === null || $parsed->toDateString() !== $dateString) {
                $this->error(sprintf('Data non valida: %s.', $dateString));

                return self::FAILURE;
            }

            $targetDate = $parsed;
        } else {
            $targetDate = CarbonImmutable::now(DailyMissionService::ROME_TIMEZONE);
        }

        $assigned = $dailyMissionService->assignForDate($targetDate);

        $this->info(sprintf(
            'Missioni giornaliere assegnate per il %s: %d nuovi record.',
            $targetDate->toDateString(),
            $assigned,
        ));

        return self::SUCCESS;
    }
}
