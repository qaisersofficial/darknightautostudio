<?php

return [

    /*
    | Stays false until launch day. While false, every response tells search
    | engines not to index it.
    */
    'indexable' => (bool) env('SITE_INDEXABLE', false),

    /*
    | Launch day: send visitors who arrive by any other address (the onrender.com
    | one, or www) to the address in APP_URL with a permanent redirect, so search
    | engines see one copy of the site. Leave false until APP_URL is the final address.
    */
    'redirect_to_app_url' => (bool) env('REDIRECT_TO_APP_URL', false),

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
