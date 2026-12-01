<?php

namespace App\Models\Concerns;

use App\Support\CatalogCache;

trait FlushesCatalogCache
{
    public static function bootFlushesCatalogCache(): void
    {
        $flush = fn () => CatalogCache::flush();
        static::saved($flush);
        static::deleted($flush);
    }
}
