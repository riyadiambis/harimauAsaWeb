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

    // Kuncinya hanya di .env server. Mode uji berlaku selama `produksi` belum true.
    'midtrans' => [
        'aktif' => (bool) env('MIDTRANS_AKTIF', false),
        'produksi' => (bool) env('MIDTRANS_PRODUKSI', false),
        'server_key' => env('MIDTRANS_SERVER_KEY'),
    ],

    // Masuk dengan Google. Mati selama kosong.
    'google' => [
        'id' => env('GOOGLE_ID'),
        'rahasia' => env('GOOGLE_RAHASIA'),
    ],

    // Kunci notifikasi perangkat, dibuat `php artisan pengingat:pasang-kunci`.
    'pengingat' => [
        'publik' => env('PENGINGAT_PUBLIK'),
        'privat' => env('PENGINGAT_PRIVAT'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
