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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/').'/dang-nhap/google/callback'),
        'guzzle' => [
            'verify' => (static function (): string|bool {
                $iniCa = trim((string) ini_get('curl.cainfo'));
                if ($iniCa !== '' && is_file($iniCa)) {
                    return $iniCa;
                }
                foreach ([
                    'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
                    'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt',
                ] as $caPath) {
                    if (is_file($caPath)) {
                        return $caPath;
                    }
                }

                return true;
            })(),
        ],
    ],

];
