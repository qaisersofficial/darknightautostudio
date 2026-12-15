<?php

namespace App\Support;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * Finished public pages and the data they need, in a store of their own so that
 * clearing it leaves rate limits and other cached values alone.
 */
class PageCache
{
    public static function store(): Repository
    {
        return Cache::store('pages');
    }

    public static function clear(): void
    {
        self::store()->clear();
    }
}
