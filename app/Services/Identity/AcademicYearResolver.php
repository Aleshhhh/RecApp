<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Carbon\CarbonImmutable;

final class AcademicYearResolver
{
    public const int MIN_ENROLLMENT_YEAR = 2010;

    /**
     * Return the starting calendar year of the current Italian academic year
     * (starts in September: Sep-Dec => current year, Jan-Aug => previous year).
     */
    public static function currentAcademicYear(?CarbonImmutable $now = null): int
    {
        $date = $now ?? CarbonImmutable::now('Europe/Rome');

        return $date->month >= 9 ? $date->year : $date->year - 1;
    }

    /**
     * Derive the standard enrollment year from a student's study year (1 = current academic year).
     */
    public static function enrollmentYearForStudyYear(int $yearOfStudy, ?CarbonImmutable $now = null): int
    {
        $normalizedYear = max(1, $yearOfStudy);
        $computed = self::currentAcademicYear($now) - ($normalizedYear - 1);

        return max(self::MIN_ENROLLMENT_YEAR, $computed);
    }

    /**
     * Derive the study year from an enrollment year, clamped to [1, $durationYears].
     */
    public static function studyYearForEnrollmentYear(int $enrollmentYear, int $durationYears = 3, ?CarbonImmutable $now = null): int
    {
        $maxYear = max(1, $durationYears);
        $computed = self::currentAcademicYear($now) - $enrollmentYear + 1;

        return max(1, min($maxYear, $computed));
    }
}
