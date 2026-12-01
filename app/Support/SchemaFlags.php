<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cheap "has this migration been applied yet?" checks.
 *
 * Render deploys code before migrations run, so new features detect their
 * schema at runtime. Results are memoised per DB connection and, outside
 * tests, in the local file cache for a few minutes so a normal request does
 * not pay extra round-trips to Supabase. After a migration is applied the
 * feature switches on within FILE_TTL seconds (or run `php artisan cache:clear`).
 */
final class SchemaFlags
{
    public const FILE_TTL = 300;

    private static ?\WeakMap $memo = null;

    public static function has(string $key, callable $probe): bool
    {
        $connection = DB::connection();
        self::$memo ??= new \WeakMap();
        $known = self::$memo[$connection] ?? [];
        if (array_key_exists($key, $known)) {
            return $known[$key];
        }

        $value = app()->environment('testing')
            ? (bool) $probe()
            : (bool) self::fileCache()->remember('schema-flag:'.$connection->getName().':'.$key, self::FILE_TTL, fn () => (bool) $probe());

        $known[$key] = $value;
        self::$memo[$connection] = $known;

        return $value;
    }

    public static function forget(): void
    {
        self::$memo = null;
    }

    private static function fileCache(): \Illuminate\Contracts\Cache\Repository
    {
        try {
            return Cache::store('file');
        } catch (\Throwable) {
            return Cache::store();
        }
    }
}
