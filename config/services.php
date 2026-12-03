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

    /*
    | Payment gateway Funfull. Tambah driver baru (mis. 'midtrans' => App\Payments\MidtransGateway::class)
    | lalu set PAYMENT_DRIVER di .env. Batas waktu bayar default bisa diubah Admin di Pengaturan Sistem.
    */
    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'manual'),
        'drivers' => [
            'manual' => App\Payments\ManualGateway::class,
        ],
        'expire_minutes' => (int) env('PAYMENT_EXPIRE_MINUTES', 60),
    ],

    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'manual'),
        'drivers' => [
            'manual' => App\Payments\ManualGateway::class,
            'midtrans' => App\Payments\MidtransGateway::class,   // <- tambah
        ],
        'expire_minutes' => (int) env('PAYMENT_EXPIRE_MINUTES', 60),
    ],

    'midtrans' => [                                              // <- blok baru
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

];
