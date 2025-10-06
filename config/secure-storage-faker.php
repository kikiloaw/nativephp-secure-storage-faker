<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Secure Storage Faker Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration options for the SecureStorage Faker
    | package. These options control how the faker behaves when the native
    | SecureStorage is not available.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | The prefix used for cache keys when storing data in the faker
    | implementation. This helps separate faker data from other cache data.
    |
    */
    'cache_prefix' => env('SECURE_STORAGE_CACHE_PREFIX', 'secure_storage_'),

    /*
    |--------------------------------------------------------------------------
    | Force Faker Mode
    |--------------------------------------------------------------------------
    |
    | When set to true, this will force the use of the faker implementation
    | even when the native SecureStorage is available. This is useful for
    | testing or when you want to ensure consistent behavior.
    |
    */
    'force_faker' => env('SECURE_STORAGE_FORCE_FAKER', false),

    /*
    |--------------------------------------------------------------------------
    | Environment Detection
    |--------------------------------------------------------------------------
    |
    | Configuration for how the package detects if it's running in a native
    | environment. You can customize these checks based on your setup.
    |
    */
    'environment_detection' => [
        'check_nativephp_constant' => env('SECURE_STORAGE_CHECK_CONSTANT', true),
        'check_nativephp_env' => env('SECURE_STORAGE_CHECK_ENV', true),
        'check_server_var' => env('SECURE_STORAGE_CHECK_SERVER', true),
        'check_sapi_name' => env('SECURE_STORAGE_CHECK_SAPI', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Debug Logging
    |--------------------------------------------------------------------------
    |
    | Enable detailed logging for debugging purposes. This will log all
    | operations and environment detection results.
    |
    */
    'debug_logging' => env('SECURE_STORAGE_DEBUG', env('APP_DEBUG', false)),

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the cache backend used by the faker implementation.
    | You can specify a different cache store if needed.
    |
    */
    'cache' => [
        'store' => env('SECURE_STORAGE_CACHE_STORE', 'default'),
        'ttl' => env('SECURE_STORAGE_CACHE_TTL', null), // null means forever
    ],
];
