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

    'google_places' => [
        'key' => env('GOOGLE_PLACES_API_KEY'),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
    ],

    'netgsm_whatsapp' => [
        'enabled' => (bool) env('NETGSM_WHATSAPP_ENABLED', false),
        'base_url' => env('NETGSM_WHATSAPP_BASE_URL', 'https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp'),
        'auth_type' => env('NETGSM_WHATSAPP_AUTH_TYPE', 'basic'),
        'username' => env('NETGSM_WHATSAPP_USERNAME'),
        'password' => env('NETGSM_WHATSAPP_PASSWORD'),
        'token' => env('NETGSM_WHATSAPP_TOKEN'),
        'from' => env('NETGSM_WHATSAPP_FROM'),
        'admin_phone' => env('NETGSM_WHATSAPP_ADMIN_PHONE'),
    ],

    'paytr' => [
        'merchant_id' => env('PAYTR_MERCHANT_ID'),
        'merchant_key' => env('PAYTR_MERCHANT_KEY'),
        'merchant_salt' => env('PAYTR_MERCHANT_SALT'),
        'test_mode' => env('PAYTR_TEST_MODE', '1'),
    ],

];
