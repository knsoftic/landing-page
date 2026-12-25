<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class Search
{
    /**
     * Rows where one of the columns contains the text. The signs % and _ are searched as they are.
     *
     * @param  list<string>  $columns
     */
    public static function in(Builder $query, array $columns, string $text): Builder
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%';
        $parts = array_map(fn (string $column) => $query->getModel()->qualifyColumn($column)." like ? escape '!'", $columns);

        return $query->whereRaw('('.implode(' or ', $parts).')', array_fill(0, count($columns), $like));
    }
}
