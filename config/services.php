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

    'ai_quiz' => [
        'enabled' => (bool) env('AI_QUIZ_ENABLED', false),
        'driver' => (string) env('AI_QUIZ_DRIVER', 'manual'),
        'base_url' => rtrim((string) env('AI_QUIZ_API_URL', 'https://api.openai.com/v1'), '/'),
        'api_key' => env('AI_QUIZ_API_KEY'),
        'model' => (string) env('AI_QUIZ_MODEL', 'gpt-4o-mini'),
        'timeout_seconds' => max(1, (int) env('AI_QUIZ_TIMEOUT_SECONDS', 30)),
    ],

];
