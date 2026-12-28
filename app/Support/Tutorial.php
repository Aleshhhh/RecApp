<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * The video that explains a section of the site (ADR-017). Files and texts come from scripts/record-tutorials.mjs.
 */
final class Tutorial
{
    /**
     * @return array{title: string, seconds: int, chapters: non-empty-list<array{at: float|int, title: string}>}
     */
    public static function find(string $key): array
    {
        return self::all()[$key] ?? throw new InvalidArgumentException("Nessun video tutorial per [{$key}].");
    }

    /**
     * @return array<string, array{title: string, seconds: int, chapters: non-empty-list<array{at: float|int, title: string}>}>
     */
    public static function all(): array
    {
        return json_decode((string) file_get_contents(resource_path('data/tutorials.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /** With the date of the file, so that a new recording never meets the old one kept by the browser. */
    public static function url(string $file): string
    {
        return asset("videos/{$file}").'?v='.filemtime(public_path("videos/{$file}"));
    }
}
