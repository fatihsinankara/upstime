<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ups!time
    |--------------------------------------------------------------------------
    |
    | Core settings for the monitoring engine. Everything here can be tuned
    | through environment variables so nothing secret lives in the repo.
    |
    */

    /*
    | Signature shown centered in the status page footer (light / dark variants).
    | Set both to an empty value in .env to hide it.
    */
    'branding' => [
        'footer_signature' => env('UPSTIME_FOOTER_SIGNATURE', 'https://cdn.fskdns.com/v2/FSKLabs-Footer-Signature.svg'),
        'footer_signature_dark' => env('UPSTIME_FOOTER_SIGNATURE_DARK', 'https://cdn.fskdns.com/v2/FSKLabs-Footer-Signature-Dark.svg'),
        'footer_signature_url' => env('UPSTIME_FOOTER_SIGNATURE_URL', 'https://fsklabs.com'),
    ],

    'locales' => [
        'tr' => 'Türkçe',
        'en' => 'English',
    ],

    'checks' => [
        // Default interval (seconds) between two checks of a monitor.
        'default_interval' => (int) env('UPSTIME_DEFAULT_INTERVAL', 60),

        // A monitor counts as due this many seconds before its next_check_at, so checks that
        // finish slightly after a scheduler tick are not pushed back a whole tick.
        'due_tolerance' => (int) env('UPSTIME_DUE_TOLERANCE', 10),

        // Default timeout (seconds) for a single check.
        'default_timeout' => (int) env('UPSTIME_DEFAULT_TIMEOUT', 10),

        // Consecutive failures before a monitor is marked as down.
        'default_retries' => (int) env('UPSTIME_DEFAULT_RETRIES', 2),

        // User agent sent with HTTP checks.
        'user_agent' => env('UPSTIME_USER_AGENT', 'Upstime/1.0 (+https://github.com/fatihsinankara/upstime)'),

        // Response time (ms) above which an "up" monitor is shown as degraded. 0 disables.
        'degraded_threshold_ms' => (int) env('UPSTIME_DEGRADED_THRESHOLD_MS', 0),

        // Path to the ping binary. Leave null to use "ping" from PATH.
        'ping_binary' => env('UPSTIME_PING_BINARY'),

        // Queue to dispatch check jobs on.
        'queue' => env('UPSTIME_QUEUE', 'default'),
    ],

    'heartbeat' => [
        // Grace period (seconds) after the expected interval before a heartbeat monitor goes down.
        'default_grace' => (int) env('UPSTIME_HEARTBEAT_GRACE', 300),
    ],

    'ssl' => [
        // Warn when a certificate expires within this many days.
        'default_warn_days' => (int) env('UPSTIME_SSL_WARN_DAYS', 14),
    ],

    'retention' => [
        // Raw check rows older than this are pruned. Daily stats are kept forever.
        'checks_days' => (int) env('UPSTIME_CHECK_RETENTION_DAYS', 30),
    ],

    'status_page' => [
        // Number of days shown in the uptime bars.
        'history_days' => (int) env('UPSTIME_HISTORY_DAYS', 90),

        // Auto refresh interval (seconds) on the public page. 0 disables.
        'refresh_seconds' => (int) env('UPSTIME_REFRESH_SECONDS', 60),
    ],

    'incidents' => [
        // Automatically open/resolve incidents when monitors go down/up.
        'auto_create' => (bool) env('UPSTIME_AUTO_INCIDENTS', true),
    ],

    'notifications' => [
        // Fallback notification targets configured purely via .env (optional).
        'mail_to' => env('UPSTIME_NOTIFY_MAIL'),
        'telegram_bot_token' => env('UPSTIME_TELEGRAM_BOT_TOKEN'),
        'telegram_chat_id' => env('UPSTIME_TELEGRAM_CHAT_ID'),
        'webhook_url' => env('UPSTIME_WEBHOOK_URL'),
    ],

];
