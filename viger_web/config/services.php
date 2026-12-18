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

    // Kết nối CRM (HOP_DONG_KET_NOI mục 4): form liên hệ gửi POST {url}/leads với token kênh website.
    // Để trống CRM_API_URL / CRM_API_TOKEN => không gửi, form chỉ lưu ở web chính.
    'crm' => [
        'url' => env('CRM_API_URL'),
        'token' => env('CRM_API_TOKEN'),
        'consent_version' => env('CRM_CONSENT_VERSION', 'lien-he-2026-11'),
    ],

    // Dịch vụ chatbot (viger_chatbot): trình duyệt gọi POST {url}/chat. Không có token (API công khai,
    // giới hạn theo IP + CORS phía chatbot). Để trống => widget dùng câu trả lời soạn sẵn.
    // Cloudflare Turnstile cho form nhận lead (/lien-he). Để trống => tắt (môi trường dev).
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'chatbot' => [
        'url' => env('CHATBOT_API_URL'),
        // Chatbot đọc tri thức (Admin > Tri thức Chatbot) qua GET /api/v1/chatbot/knowledge.
        // Chỉ lưu bản băm SHA-256 của token: php -r "echo hash('sha256', 'TOKEN');"
        'knowledge_token_hash' => env('CHATBOT_KNOWLEDGE_TOKEN_HASH'),
    ],


    // Google Analytics 4 (gắn ở layouts/app.blade.php qua partials/google-analytics). Để trống => tắt.
    'google_analytics' => [
        'id' => env('GA_MEASUREMENT_ID', 'G-N8Y60RZ9SJ'),
        // Đọc số liệu cho Dashboard admin (App\Support\GoogleAnalytics)
        'property_id' => env('GA_PROPERTY_ID'),
        'credentials' => env('GA_CREDENTIALS', 'storage/app/private/google-analytics.json'),
        // Hoặc kết nối bằng tài khoản Google (trang Kết nối Google Analytics). Trống => dùng client của Google Drive.
        'oauth_client_id' => env('GA_OAUTH_CLIENT_ID'),
        'oauth_client_secret' => env('GA_OAUTH_CLIENT_SECRET'),
    ],
];
