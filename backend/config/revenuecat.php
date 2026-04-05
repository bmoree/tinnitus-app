<?php

return [

    /*
    |--------------------------------------------------------------------------
    | RevenueCat API Key
    |--------------------------------------------------------------------------
    |
    | Secret API key from RevenueCat dashboard (Settings > API Keys).
    | Used for server-side API calls to verify subscriber state.
    |
    */

    'api_key' => env('REVENUECAT_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Signing Secret
    |--------------------------------------------------------------------------
    |
    | Authorization header value configured in RevenueCat webhook settings.
    | Used to verify incoming webhook requests are from RevenueCat.
    |
    */

    'webhook_secret' => env('REVENUECAT_WEBHOOK_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | API Base URL
    |--------------------------------------------------------------------------
    |
    | RevenueCat REST API v1 base URL.
    |
    */

    'api_base_url' => env('REVENUECAT_API_BASE_URL', 'https://api.revenuecat.com/v1'),

    /*
    |--------------------------------------------------------------------------
    | Entitlement Mapping
    |--------------------------------------------------------------------------
    |
    | Maps semantic gate names used in middleware to RevenueCat entitlement IDs.
    | Routes use: Route::middleware('entitled:premium')
    | The entitlement ID is resolved from env vars, allowing different RC
    | entitlement IDs per environment without code changes.
    |
    | Example: entitled:premium checks for the RC entitlement ID stored in
    | RC_ENTITLEMENT_PREMIUM (defaults to 'pro').
    |
    */

    'entitlements' => [
        'premium' => env('RC_ENTITLEMENT_PREMIUM', 'pro'),
    ],

];
