<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PMS API Base URL
    |--------------------------------------------------------------------------
    |
    | The base URL used to access the PMS API.
    | This can be changed depending on the environment
    | (local, staging, production).
    |
    */

    'base_url' => env('PMS_API_BASE_URL', 'https://api.pms.donatix.info'),

    /*
    |--------------------------------------------------------------------------
    | Additional PMS API Settings
    |--------------------------------------------------------------------------
    |
    | Other API related settings such as access keys,
    | timeout durations, max retries, etc.
    |
    */

    'timeout' => env('PMS_API_TIMEOUT', 10),

    'max_retries' => env('PMS_API_MAX_RETRIES', 3),

    /*
    |--------------------------------------------------------------------------
    | Date to sync data updated after
    |--------------------------------------------------------------------------
    |
    | This date will be used as default "updated after" filter
    | when syncing data from PMS API.
    |
    */

    'updated_after' => env('PMS_API_UPDATED_AFTER', '2025-07-20 00:00:00'),

];
