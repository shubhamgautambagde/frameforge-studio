<?php
/** Application-wide, non-secret configuration. Secrets live in config/env.php. */
return [
    'name' => env('APP_NAME', 'FrameForge Studio'),
    'env'  => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url'  => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
    'key'  => (string) env('APP_KEY', ''),
    'timezone' => (string) env('APP_TIMEZONE', 'UTC'),

    // Branding defaults; overridable per workspace in settings table.
    'brand' => [
        'color_primary'   => '#4f46e5',
        'color_primary_hover' => '#4338ca',
        'color_accent'    => '#0ea5e9',
        'logo_text'       => 'FrameForge',
        'support_email'  => 'support@example.test',
        'locale_default'  => 'en',
        'currency_default' => 'INR',
    ],

    'security' => [
        'session_name'     => 'FFSESSID',
        'session_lifetime' => 7200,          // seconds; idle expiry
        'session_absolute' => 86400,
        'password_min'     => 10,
        'reset_token_ttl'  => 3600,
        'login_max_attempts' => 5,           // per email+IP window
        'login_window_sec'  => 300,
        'csrf_key'         => 'csrf_token',
    ],

    'limits' => [
        'scene_min_seconds' => 2,
        'scene_max_seconds' => 600,
        'clip_max_bytes'    => (int) env('UPLOAD_MAX_BYTES', 20 * 1024 * 1024),
        'clip_allowed_mimes' => ['video/mp4', 'video/webm', 'image/png', 'image/jpeg', 'image/webp'],
        'clip_allowed_ext'   => ['mp4', 'webm', 'png', 'jpg', 'jpeg', 'webp'],
        'default_projects_free' => 3,
        'default_scenes_per_project' => 20,
        'default_credits_free' => 10,
        'credit_cost_ai_job'   => 5,         // per requested AI render attempt
        'credit_cost_export'   => 1,
    ],

    'captions' => [
        'max_cues_per_track' => 500,
    ],

    'paths' => [
        'storage' => APP_ROOT . '/storage',
        'private' => APP_ROOT . '/storage/private',
        'logs'    => APP_ROOT . '/storage/logs',
    ],
];
