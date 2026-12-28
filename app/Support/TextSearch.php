<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class TextSearch
{
    /**
     * Keeps the rows that have every word of the text in one of the columns. Order, capitals and accents do not
     * count (ADR-020): "reti complessita" finds "Complessità delle reti". An empty text keeps them all.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  non-empty-list<literal-string>  $columns
     */
    public static function apply(Builder $query, ?string $text, array $columns): void
    {
        foreach (preg_split('/\s+/u', $text ?? '', flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            // %, _ and \ typed by the user are ordinary characters.
            $pattern = '%'.addcslashes($word, '%_\\').'%';

            $query->where(static function (Builder $either) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    $either->orWhereRaw("unaccent({$column}) ilike unaccent(?)", [$pattern]);
                }
            });
        }
    }
}
