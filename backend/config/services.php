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

    'asocodij' => [
        'base_url' => rtrim((string) env('ASOCODIJ_API_BASE_URL', 'https://asocodij.com.ar/api/v1'), '/'),
        'token' => env('ASOCODIJ_API_TOKEN', ''),
        'timeout' => (int) env('ASOCODIJ_API_TIMEOUT', 60),
        'connect_timeout' => (int) env('ASOCODIJ_API_CONNECT_TIMEOUT', 10),
        'retry_times' => (int) env('ASOCODIJ_API_RETRY_TIMES', 5),
        'retry_base_sleep_ms' => (int) env('ASOCODIJ_API_RETRY_BASE_SLEEP_MS', 1500),
        'page_delay_ms' => (int) env('ASOCODIJ_API_PAGE_DELAY_MS', 500),
        'inscripciones_desde' => env('ASOCODIJ_INSCRIPCIONES_DESDE'),
    ],

    'mercadopago' => [
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN', ''),
        'public_key' => env('MERCADOPAGO_PUBLIC_KEY', ''),
        'environment' => env('MERCADOPAGO_ENVIRONMENT', 'sandbox'),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET', ''),
        'webhook_tolerance_seconds' => (int) env('MERCADOPAGO_WEBHOOK_TOLERANCE_SECONDS', 300),
        'webhook_url' => env('MERCADOPAGO_WEBHOOK_URL', ''),
        'currency_id' => env('MERCADOPAGO_CURRENCY_ID', 'ARS'),
    ],

];
