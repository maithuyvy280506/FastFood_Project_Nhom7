<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Normalizer;
use PDO;

class DatabaseSearch
{
    public static function keyword(Request $request): string
    {
        $search = $request->query('search');

        return is_string($search) ? trim($search) : '';
    }

    /**
     * @param  list<string>  $columns
     * @param  list<string>  $expressions  SQL expressions defined by the application.
     */
    public static function apply(Builder $query, string $keyword, array $columns, array $expressions = []): Builder
    {
        if ($keyword === '') {
            return $query;
        }

        $connection = $query->getModel()->getConnection();
        $sqlite = $connection->getDriverName() === 'sqlite';
        if ($sqlite) {
            $connection->getReadPdo()->sqliteCreateFunction('fold_search_text', self::fold(...), 1, PDO::SQLITE_DETERMINISTIC);
        }

        $keyword = self::fold($keyword);
        $pattern = '%'.strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $fields = [...$connection->getQueryGrammar()->wrapArray($columns), ...$expressions];

        return $query->where(function (Builder $matches) use ($fields, $pattern, $sqlite): void {
            foreach ($fields as $field) {
                $text = $sqlite
                    ? "fold_search_text($field)"
                    : "REPLACE(LOWER(CONVERT($field USING utf8mb4)), 'đ', 'd') COLLATE utf8mb4_unicode_ci";

                $matches->orWhereRaw("$text LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }

    public static function numberCode(Builder $query, string $column, string $prefix): string
    {
        $connection = $query->getModel()->getConnection();
        $column = $connection->getQueryGrammar()->wrap($column);

        return $connection->getDriverName() === 'sqlite'
            ? "PRINTF('$prefix%03d', $column)"
            : "CONCAT('$prefix', LPAD($column, GREATEST(3, CHAR_LENGTH($column)), '0'))";
    }

    public static function formattedDate(Builder $query, string $column): string
    {
        $connection = $query->getModel()->getConnection();
        $column = $connection->getQueryGrammar()->wrap($column);

        return $connection->getDriverName() === 'sqlite'
            ? "STRFTIME('%d/%m/%Y %H:%M', $column)"
            : "DATE_FORMAT($column, '%d/%m/%Y %H:%i')";
    }

    private static function fold(?string $value): string
    {
        $lower = mb_strtolower($value ?? '', 'UTF-8');
        $decomposed = Normalizer::normalize($lower, Normalizer::FORM_D);

        return str_replace('đ', 'd', preg_replace('/\p{Mn}+/u', '', $decomposed ?: $lower) ?? $lower);
    }
}
