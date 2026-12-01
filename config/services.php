<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'null'),
        'endpoint' => env('SMS_API_URL'),
        'token' => env('SMS_API_TOKEN'),
        'sender' => env('SMS_SENDER', 'SUKI SHOP'),
        'timeout' => env('SMS_TIMEOUT', 10),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // Delivery maps (Leaflet). Defaults need no API key: OpenStreetMap tiles and
    // the public OSRM demo router. For production traffic, point these at a
    // provider you have an agreement with (e.g. MapTiler raster tiles, self-hosted OSRM).
    'maps' => [
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'tile_attribution' => env('MAP_TILE_ATTRIBUTION', '&copy; OpenStreetMap contributors'),
        'routing_enabled' => (bool) env('MAP_ROUTING_ENABLED', true),
        'routing_url' => env('MAP_ROUTING_URL', 'https://router.project-osrm.org/route/v1/driving'),
    ],

    'maptiler' => [
        // A full MapTiler-compatible style URL. Keep keys in .env, never in source.
        'style_url' => env('MAPTILER_STYLE_URL'),
    ],

    'shopping_assistant' => [
        'enabled' => env('SHOPPING_ASSISTANT_ENABLED', false),
        'provider' => env('SHOPPING_ASSISTANT_PROVIDER'),
        'model' => env('SHOPPING_ASSISTANT_MODEL'),
        'key' => env('SHOPPING_ASSISTANT_API_KEY'),
        'endpoint' => env('SHOPPING_ASSISTANT_ENDPOINT'),
        'timeout' => env('SHOPPING_ASSISTANT_TIMEOUT', 3),
    ],

    'transactional_sms' => [
        // Safe by default: log/test records an auditable non-network send.
        'enabled' => env('TRANSACTIONAL_SMS_ENABLED', false),
        'driver' => env('TRANSACTIONAL_SMS_DRIVER', 'log'),
        'sender' => env('TRANSACTIONAL_SMS_SENDER', 'SUKI SHOP'),
        'endpoint' => env('TRANSACTIONAL_SMS_ENDPOINT'),
        'api_key' => env('TRANSACTIONAL_SMS_API_KEY'),
        'timeout' => (int) env('TRANSACTIONAL_SMS_TIMEOUT', 4),
    ],

];
