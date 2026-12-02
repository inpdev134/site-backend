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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    // Внешний сервис конфигурации сайтов: токен и общий секрет импорта/CRM.
    // Значения должны задаваться в .env и ротироваться при утечке.
    'manager' => [
        'url' => env('MANAGER_API_URL', 'https://manager.cars.adsys.me'),
        'token' => env('MANAGER_API_TOKEN', ''),
    ],

    'import' => [
        'secret' => env('IMPORT_SECRET', ''),
    ],

    // SmartStorage CDN для изображений авто.
    'smartstorage' => [
        'cdn_url' => env('SMARTSTORAGE_CDN_URL', 'https://scdn.adsys.me'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
