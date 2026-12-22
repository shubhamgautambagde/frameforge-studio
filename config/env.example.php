<?php
/**
 * Environment example. Copy to config/env.php (git-ignored, outside web root)
 * during installation. Never commit real secrets. env.php returns an array.
 */
return [
    'APP_ENV'      => 'production',            // local | testing | production
    'APP_DEBUG'    => false,                   // true only locally; no stack traces in public output
    'APP_NAME'     => 'FrameForge Studio',
    'APP_URL'      => 'https://example.test',  // no trailing slash; used for absolute URLs/OG tags
    'APP_KEY'      => 'change-me-64-hex-chars-generated-by-installer',
    'APP_TIMEZONE' => 'UTC',

    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => 3306,
    'DB_NAME' => 'frameforge',
    'DB_USER' => 'frameforge',
    'DB_PASS' => '',
    'DB_CHARSET' => 'utf8mb4',

    // Mail driver: log (default MVP) | smtp (configure below when ready)
    'MAIL_DRIVER' => 'log',
    'SMTP_HOST' => '', 'SMTP_PORT' => 587, 'SMTP_USER' => '', 'SMTP_PASS' => '',
    'MAIL_FROM_ADDRESS' => 'no-reply@example.test', 'MAIL_FROM_NAME' => 'FrameForge Studio',

    // AI video provider: disabled until owner supplies credentials in admin UI.
    'PROVIDER_DRIVER' => 'disabled',           // disabled | openai-compatible | replicate-like
    'PROVIDER_API_KEY' => '',                  // stored encrypted in DB when set via admin UI
    'PROVIDER_BASE_URL' => '',
    'PROVIDER_MODEL' => '',
    'PROVIDER_WEBHOOK_SECRET' => '',

    // Payment gateway: disabled until configured.
    'PAYMENT_DRIVER' => 'disabled',            // disabled | stripe | paypal
    'PAYMENT_WEBHOOK_SECRET' => '',

    'UPLOAD_MAX_BYTES' => 20 * 1024 * 1024,    // per plan can be lower
];
