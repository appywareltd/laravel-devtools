<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Debug Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, debug routes are registered providing database browsing,
    | login-as functionality, log viewing, and data change tracking.
    | Recommended for: preview, uat, local environments.
    |
    */
    'debug' => env('DEVTOOLS_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Monitoring Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, monitoring routes are registered providing health checks,
    | performance metrics, and error tracking.
    | Recommended for: uat, production environments.
    |
    */
    'monitoring' => env('DEVTOOLS_MONITORING', false),

    /*
    |--------------------------------------------------------------------------
    | Route Prefix
    |--------------------------------------------------------------------------
    |
    | The prefix for all devtools routes. Debug routes will be at
    | /{prefix}/debug/* and monitoring routes at /{prefix}/monitoring/*
    |
    */
    'prefix' => env('DEVTOOLS_PREFIX', '__devtools'),

    /*
    |--------------------------------------------------------------------------
    | Allowed Origins (CORS)
    |--------------------------------------------------------------------------
    |
    | Origins allowed to access devtools endpoints. Use '*' for any origin,
    | or specify domains like 'https://app.example.com'.
    |
    */
    'allowed_origins' => env('DEVTOOLS_ALLOWED_ORIGINS', '*'),

    /*
    |--------------------------------------------------------------------------
    | Tables to Exclude from Data Change Tracking
    |--------------------------------------------------------------------------
    |
    | These tables will not be tracked for INSERT/UPDATE/DELETE operations.
    |
    */
    'exclude_tables' => [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'failed_jobs',
        'personal_access_tokens',
    ],
];