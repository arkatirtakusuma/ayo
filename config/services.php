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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/openai/'),
        'embedding_model' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
        'chat_model' => env('GEMINI_CHAT_MODEL', 'gemini-flash-lite-latest'),
    ],

    'satudata' => [
        'base_url' => env('SATUDATA_BASE_URL', 'https://g.jogjakota.go.id/satu-data-public-api/1.0'),
        'proxy_token' => env('SATUDATA_PROXY_TOKEN', 'kKeoIROMBnFihaUl03s6U0SoUBQhZDZJ'),
        'timeout' => 90,
    ],
    'bps' => [
        'api_key' => env('BPS_API_KEY'),
        'base_url' => env('BPS_BASE_URL', 'https://webapi.bps.go.id/v1/api'),
        'timeout' => 60,
    ],

];
