<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Cache TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | How long to cache metadata query results. eBay metadata changes rarely,
    | so a long TTL is safe. Set to 0 to disable caching.
    |
    */
    'cache_ttl' => (int) env('EBAY_METADATA_CACHE_TTL', 3600),
];
