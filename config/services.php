<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
    | Integrasi REST API SIP-UKM (backend Node.js/Express).
    | Dipakai klien web untuk membaca dan mengubah data lewat API.
    */
    'sip_ukm_api' => [
        'base_url' => env('SIP_UKM_API_URL'),
        'timeout' => (int) env('SIP_UKM_API_TIMEOUT', 10),
        'email' => env('SIP_UKM_API_EMAIL'),
        'password' => env('SIP_UKM_API_PASSWORD'),
        'token_ttl' => (int) env('SIP_UKM_API_TOKEN_TTL', 3000),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
