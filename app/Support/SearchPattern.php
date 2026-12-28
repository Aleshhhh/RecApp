<?php

declare(strict_types=1);

namespace App\Support;

final class SearchPattern
{
    /**
     * "Contains this text" pattern for ILIKE: %, _ and \ typed by the user are ordinary characters.
     */
    public static function contains(string $term): string
    {
        return '%'.addcslashes(trim($term), '%_\\').'%';
    }
}
