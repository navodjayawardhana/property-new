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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI'),
    ],

    // Primary SMS gateway. When user_id/api_key are empty the app falls back to notify_lk below.
    'smslenz' => [
        'base_url'  => env('SMSLENZ_BASE_URL', 'https://smslenz.lk/api'),
        'user_id'   => env('SMSLENZ_USER_ID'),
        'api_key'   => env('SMSLENZ_API_KEY'),
        'sender_id' => env('SMSLENZ_SENDER_ID', 'SMSlenzDEMO'),
    ],

    'notify_lk' => [
        'user_id'    => env('NOTIFY_LK_USER_ID'),
        'api_key'    => env('NOTIFY_LK_API_KEY'),
        'service_id' => env('NOTIFY_LK_SERVICE_ID'),
    ],

    // Monthly SMS to customers whose ads were posted by staff (sms:listing-reminders).
    'listing_reminder' => [
        'enabled' => env('LISTING_REMINDER_SMS_ENABLED', false),
    ],

    'payhere' => [
        'merchant_id'     => env('PAYHERE_MERCHANT_ID'),
        'merchant_secret' => env('PAYHERE_MERCHANT_SECRET'),
        'sandbox'         => env('PAYHERE_SANDBOX', true),
    ],

    'admin' => [
        'email'    => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
