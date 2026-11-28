<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dummy user simulation
    |--------------------------------------------------------------------------
    |
    | When enabled, an unauthenticated visitor may pick an active dummy user to
    | act as. Real authentication always takes precedence, and the feature is
    | disabled by default outside local/testing environments.
    |
    */
    'dummy_users_enabled' => env(
        'PROJECTO_DUMMY_USERS',
        in_array(env('APP_ENV', 'production'), ['local', 'testing'], true),
    ),

    'api' => [
        'rate_limit_per_minute' => (int) env('PROJECTO_API_RATE_LIMIT', 120),
    ],

    'attachments' => [
        'disk' => 'local',
        'max_kilobytes' => 10240,
        'extensions' => 'jpg,jpeg,png,gif,webp,pdf,txt,md,csv,doc,docx,xls,xlsx,zip',
    ],
];
