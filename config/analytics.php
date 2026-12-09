<?php

// Google Analytics (GA4) for the admin dashboard, read by spatie/laravel-analytics.
// Uses the same env variable and credentials file the old akki-io package used.
return [

    'property_id' => env('PROPERTY_ID', env('ANALYTICS_PROPERTY_ID')),

    'service_account_credentials_json' => env('GOOGLE_SERVICE_ACCOUNT_CREDENTIALS', storage_path('app/analytics/service-account-credentials.json')),

    'cache_lifetime_in_minutes' => 60 * 24,

    'cache' => [
        'store' => 'file',
    ],
];
