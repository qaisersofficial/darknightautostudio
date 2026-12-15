<?php

namespace App\Models\Concerns;

use App\Support\PageCache;

/** Public pages are cached as finished HTML, so any change to their content clears them. */
trait ClearsPageCache
{
    protected static function bootClearsPageCache(): void
    {
        static::saved(fn () => PageCache::clear());
        static::deleted(fn () => PageCache::clear());
    }
}
