<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default API Version
    |--------------------------------------------------------------------------
    |
    | The API version used when a client calls an unversioned /api/* endpoint
    | without specifying an X-API-Version or Accept-Version header.
    |
    */
    'default_version' => env('API_DEFAULT_VERSION', 'v1'),

    /*
    |--------------------------------------------------------------------------
    | Supported API Versions
    |--------------------------------------------------------------------------
    |
    | List of all active API versions accepted by the application.
    |
    */
    'supported_versions' => [
        'v1',
    ],

    /*
    |--------------------------------------------------------------------------
    | Deprecated API Versions
    |--------------------------------------------------------------------------
    |
    | Map of deprecated versions to their optional sunset date (YYYY-MM-DD).
    | Example: 'v1' => '2027-01-01'
    |
    */
    'deprecated_versions' => [
        //
    ],

    /*
    |--------------------------------------------------------------------------
    | Version Response Header
    |--------------------------------------------------------------------------
    |
    | The HTTP header name attached to every API response indicating the
    | resolved API version.
    |
    */
    'header' => 'X-API-Version',
];
