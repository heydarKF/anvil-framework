<?php
declare(strict_types=1);

$base = dirname(__DIR__);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Cache Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default cache store that will be used by the
    | framework. You may change this to any of the stores defined below.
    |
    | Supported: "file", "database", "redis", "memcached", "array", "null"
    |
    */
    'default' => $_ENV['CACHE_DRIVER'] ?? 'file',

    /*
    |--------------------------------------------------------------------------
    | Cache Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the cache "stores" for your application as
    | well as their drivers. You may even define multiple stores for the
    | same cache driver to group types of items stored in your caches.
    |
    */
    'stores' => [

        'file' => [
            'driver' => 'file',
            'path' => $base . '/Storage/cache/data',
            'prefix' => 'anvil_cache_',
            'lock_path' => $base . '/Storage/cache/locks',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => null,
            'table' => 'cache',
            'prefix' => 'anvil_cache_',
        ],

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'null' => [
            'driver' => 'null',
        ],

        // Example Redis configuration (uncomment and configure to use)
        /*
        'redis' => [
            'driver' => 'redis',
            'connection' => 'cache',
            'prefix' => 'anvil_cache_',
        ],
        */

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | When using the "file" or "database" cache drivers, you may specify a
    | prefix that should be prepended to all cache keys. This is useful
    | when multiple applications share the same cache storage.
    |
    */
    'prefix' => 'anvil_',

    /*
    |--------------------------------------------------------------------------
    | Cache TTL (Time To Live)
    |--------------------------------------------------------------------------
    |
    | Default time-to-live for cache items in seconds.
    |
    */
    'ttl' => 3600, // 1 hour default
];