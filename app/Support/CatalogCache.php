<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache for public catalogue reads. Bumping the version invalidates every
 * cached entry at once and works with any cache driver (no tag support needed).
 */
class CatalogCache
{
    private const VERSION_KEY = 'catalog:version';

    public static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    public static function remember(string $key, int $seconds, Closure $callback)
    {
        return Cache::remember('catalog:v'.self::version().':'.$key, $seconds, $callback);
    }

    public static function flush(): void
    {
        // Start the counter first so increment() has something to bump on every driver.
        Cache::add(self::VERSION_KEY, 1);
        Cache::increment(self::VERSION_KEY);
    }
}
