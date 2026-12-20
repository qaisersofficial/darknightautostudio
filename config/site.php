<?php

return [

    /*
    | Stays false until launch day. While false, every response tells search
    | engines not to index it.
    */
    'indexable' => (bool) env('SITE_INDEXABLE', false),

    /*
    | Off on a developer's PC, so that edits to a page show at once.
    */
    'cache_pages' => (bool) env('PAGE_CACHE', env('APP_ENV') !== 'local'),

    /*
    | How long the offer box waits after a page loads, in milliseconds.
    */
    'offer_delay_ms' => (int) env('OFFER_DELAY_MS', 6000),

    /*
    | How long a finished public page stays in the cache. Saving content in the
    | admin clears it sooner.
    */
    'page_cache_seconds' => (int) env('PAGE_CACHE_SECONDS', 86400),

];
