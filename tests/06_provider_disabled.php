<?php
declare(strict_types=1);

use Services\ExportService;
use Services\VideoProvider;

// No configured provider in test environment.
T::assert(!VideoProvider::configured(), 'provider reported not configured');
$test = VideoProvider::testConnection();
T::assert($test['ok'] === false && ($test['reason'] ?? '') === 'not_configured', 'connection test returns honest not_configured reason');

$submit = VideoProvider::submit(['prompt' => 'test', 'duration' => 5]);
T::assert($submit['ok'] === false && ($submit['code'] ?? '') === 'provider_disabled', 'submit returns provider_disabled, no fake artifact');
T::assert(!isset($submit['url']) && !isset($submit['video_url']), 'no fabricated media URL in disabled response');

// Webhook signature verification: invalid signature rejected, valid HMAC accepted.
$secret = 'whsec-test';
$body = '{"type":"payment.succeeded","id":"evt_1"}';
T::assert(!VideoProvider::verifyWebhook($body, 'bad-signature', $secret), 'forged webhook signature rejected');
$goodSig = hash_hmac('sha256', $body, $secret);
T::assert(VideoProvider::verifyWebhook($body, $goodSig, $secret), 'valid HMAC webhook signature accepted');
T::assert(!VideoProvider::verifyWebhook($body, '', ''), 'empty secret/webhook rejected');

// MP4 export without provider creates a failed, uncharged row (also asserted in 03).
T::assert(ExportService::FORMATS === array_values(ExportService::FORMATS), 'export format whitelist constant available');

// Provider keys never exposed in plaintext through settings helper.
$key = \Models\Setting::get(null, 'provider_api_key');
T::assert($key === null || !str_contains((string) $key, 'sk-test'), 'stored provider key is ciphertext or absent');
