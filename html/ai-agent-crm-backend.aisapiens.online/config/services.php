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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'cdn' => [
        'url' => env('CDN_URL'), // Add your CDN URL here
    ],
    'google' => [
        'project_id' => env('GOOGLE_CLOUD_PROJECT_ID'),
        'key_file' => env('GOOGLE_CLOUD_KEY_FILE') 
        ? (str_starts_with(env('GOOGLE_CLOUD_KEY_FILE'), '/') || preg_match('/^[A-Za-z]:[\\/]/', env('GOOGLE_CLOUD_KEY_FILE')) 
            ? env('GOOGLE_CLOUD_KEY_FILE') 
            : base_path(env('GOOGLE_CLOUD_KEY_FILE')))
        : null, // Ensure base_path() is used if relative
        'bucket' => env('GOOGLE_CLOUD_STORAGE_BUCKET'),
        'cdn' => [
            'url' => env('CDN_URL'),
        ],
        'transcoder' => [
            'location' => env('GOOGLE_TRANSCODER_LOCATION', 'us-central1'),
            'pubsub_topic' => env('GOOGLE_TRANSCODER_PUBSUB_TOPIC'),
        ],
        // Optional: Add webhook secret
        'pubsub_webhook_secret' => env('GOOGLE_PUBSUB_WEBHOOK_SECRET'),
    ],

];
