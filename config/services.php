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

    'presensi_app' => [
        'disk' => env('PRESENSI_APP_DISK', 'public'),
        'storage_path' => env('PRESENSI_APP_STORAGE_PATH', 'apk/presensi-pkm-merdeka.apk'),
        'download_name' => env('PRESENSI_APP_DOWNLOAD_NAME', 'presensi-pkm-merdeka.apk'),
        'download_url' => env('PRESENSI_APP_DOWNLOAD_URL'),
        'version' => env('PRESENSI_APP_VERSION'),
        'file_size' => env('PRESENSI_APP_FILE_SIZE'),
        'updated_at' => env('PRESENSI_APP_UPDATED_AT'),
        'min_android' => env('PRESENSI_APP_MIN_ANDROID', 'Android 8.0+'),
    ],

];
