<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Hotel Identity & Financial Defaults
    |--------------------------------------------------------------------------
    */
    'hotel_name' => env('IRD_HOTEL_NAME', 'The Aurelia Grand Luxury Hotel'),
    'currency' => env('IRD_CURRENCY', 'USD'),
    'service_charge_rate' => (float) env('IRD_SERVICE_CHARGE_RATE', 10.00),
    'tax_rate' => (float) env('IRD_TAX_RATE', 5.00),
    'delivery_fee' => (float) env('IRD_DELIVERY_FEE', 0.00),

    /*
    |--------------------------------------------------------------------------
    | Guest QR Session Settings
    |--------------------------------------------------------------------------
    */
    'qr_session_ttl_hours' => (int) env('IRD_QR_SESSION_TTL_HOURS', 24),
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    /*
    |--------------------------------------------------------------------------
    | Telegram Bot API Integration
    |--------------------------------------------------------------------------
    */
    'telegram' => [
        'enabled' => (bool) env('TELEGRAM_BOT_ENABLED', false),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'kitchen_chat_id' => env('TELEGRAM_KITCHEN_CHAT_ID'),
        'butler_chat_id' => env('TELEGRAM_BUTLER_CHAT_ID'),
        'vip_manager_chat_id' => env('TELEGRAM_VIP_MANAGER_CHAT_ID'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hotel PMS Folio Integration
    |--------------------------------------------------------------------------
    */
    'pms' => [
        'driver' => env('PMS_DRIVER', 'mock_pms'), // mock_pms | opera_cloud | mews
        'base_url' => env('PMS_API_BASE_URL'),
        'api_key' => env('PMS_API_KEY'),
        'hotel_code' => env('PMS_HOTEL_CODE', 'AURELIA-01'),
        'webhook_secret' => env('PMS_WEBHOOK_SECRET'),
        'max_retry_attempts' => (int) env('PMS_MAX_RETRY_ATTEMPTS', 5),
    ],

];
