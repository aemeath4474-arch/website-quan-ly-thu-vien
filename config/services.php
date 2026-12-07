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

    'vnpay' => ['url' => env('VNPAY_URL'), 'tmn_code' => env('VNPAY_TMN_CODE'), 'hash_secret' => env('VNPAY_HASH_SECRET'), 'return_url' => env('VNPAY_RETURN_URL')],
    'momo' => ['endpoint' => env('MOMO_ENDPOINT'), 'partner_code' => env('MOMO_PARTNER_CODE'), 'access_key' => env('MOMO_ACCESS_KEY'), 'secret_key' => env('MOMO_SECRET_KEY'), 'return_url' => env('MOMO_RETURN_URL'), 'ipn_url' => env('MOMO_IPN_URL')],
    'shipping' => ['webhook_secret' => env('SHIPPING_WEBHOOK_SECRET'), 'quote_url' => env('SHIPPING_QUOTE_URL'), 'api_token' => env('SHIPPING_API_TOKEN')],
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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'gemini' => [
    'api_key' => env('GEMINI_API_KEY'),
    'model' => env('GEMINI_MODEL', 'gemini-3.1-flash-lite'),
],

];
